<?php

declare(strict_types=1);

/*
| La suite completa partida en grupos que corren a la vez, cada uno con SU base *_testing.
|   composer test:grupos            → 3 grupos: avalautoparts_a1_testing, _a2_testing, _a3_testing
|   TEST_GRUPOS=2 TEST_GRUPOS_PREFIJO=b composer test:grupos   → otra línea, sin compartir bases
| Termina en error si un grupo falla, si falta un test respecto de la suite entera o si la base está en uso.
*/

const MAXIMO_DE_GRUPOS = 3;

$raiz = str_replace('\\', '/', dirname(__DIR__));
chdir($raiz);

$grupos = (int) (getenv('TEST_GRUPOS') ?: MAXIMO_DE_GRUPOS);
$prefijo = getenv('TEST_GRUPOS_PREFIJO') ?: 'a';
if ($grupos < 1 || $grupos > MAXIMO_DE_GRUPOS || preg_match('/^[a-z]{1,8}$/', $prefijo) !== 1) {
    terminar('TEST_GRUPOS va de 1 a '.MAXIMO_DE_GRUPOS.' y TEST_GRUPOS_PREFIJO son letras minúsculas.');
}

$trabajo = "{$raiz}/.phpunit.cache/grupos-{$prefijo}";
is_dir($trabajo) || mkdir($trabajo, 0777, true);
$archivoTiempos = "{$trabajo}/tiempos.json";
$tiempos = is_file($archivoTiempos) ? (array) json_decode((string) file_get_contents($archivoTiempos), true) : [];

$esperados = contarTestsDeLaSuite();
$reparto = repartir(archivosDeTest($raiz), $tiempos, $grupos);
$pdo = conectar($raiz);

$procesos = [];
foreach ($reparto as $i => $archivos) {
    $n = $i + 1;
    $base = "avalautoparts_{$prefijo}{$n}_testing";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$base}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    // El candado vive mientras viva esta conexión: dos corridas nunca comparten base.
    if ((int) $pdo->query("SELECT GET_LOCK('tests:{$base}', 0)")->fetchColumn() !== 1) {
        terminar("La base {$base} está en uso por otra corrida. Usá otro TEST_GRUPOS_PREFIJO.");
    }

    $config = "{$trabajo}/grupo-{$n}.xml";
    $junit = "{$trabajo}/junit-{$n}.xml";
    is_file($junit) && unlink($junit);
    escribirConfig($raiz, $config, $archivos, $base);

    $salida = fopen("{$trabajo}/salida-{$n}.txt", 'w');
    $proceso = proc_open(
        // La suite entera en pocos grupos pasa los 512 MB que trae PHP por defecto en Laragon.
        [PHP_BINARY, '-d', 'memory_limit=1536M', 'vendor/bin/pest', '--configuration', $config, '--log-junit', $junit, '--do-not-cache-result'],
        [0 => ['pipe', 'r'], 1 => $salida, 2 => $salida],
        $pipes,
        $raiz,
        // TEST_TOKEN separa los discos de Storage::fake() de cada grupo.
        [...getenv(), 'TEST_TOKEN' => "{$prefijo}{$n}"],
    );
    is_resource($proceso) || terminar("No se pudo lanzar el grupo {$n}.");
    fclose($pipes[0]);
    $procesos[$n] = $proceso;
}

$fallo = false;
$total = ['tests' => 0, 'assertions' => 0, 'failures' => 0, 'errors' => 0, 'skipped' => 0];
foreach ($procesos as $n => $proceso) {
    $codigo = proc_close($proceso);
    $junit = "{$trabajo}/junit-{$n}.xml";
    $xml = is_file($junit) ? simplexml_load_file($junit) : false;
    $fallo = $fallo || $codigo !== 0 || $xml === false;
    if ($xml === false) {
        echo "Grupo {$n}: sin resultado (código {$codigo}). Ver {$trabajo}/salida-{$n}.txt\n";

        continue;
    }

    $parcial = array_fill_keys(array_keys($total), 0);
    foreach ($xml->testsuite as $suite) {
        foreach ($parcial as $clave => $_) {
            $parcial[$clave] += (int) $suite[$clave];
        }
    }
    foreach ($xml->xpath('//testcase') ?: [] as $caso) {
        $archivo = rutaRelativa($raiz, (string) $caso['file']);
        $medidos[$archivo] = ($medidos[$archivo] ?? 0.0) + (float) $caso['time'];
        if (isset($caso->failure) || isset($caso->error)) {
            echo "  FALLA  {$archivo} · {$caso['name']}\n";
        }
    }
    foreach ($parcial as $clave => $valor) {
        $total[$clave] += $valor;
    }
    echo "Grupo {$n} (código {$codigo}): ".resumen($parcial)."\n";
}

echo 'TOTAL: '.resumen($total)." · la suite entera tiene {$esperados}\n";
if ($total['tests'] !== $esperados || $total['assertions'] === 0) {
    echo "ERROR: la suma de los grupos no coincide con la suite entera.\n";
    $fallo = true;
}
if (! $fallo) {
    file_put_contents($archivoTiempos, json_encode($medidos ?? []));
}
exit($fallo ? 1 : 0);

function terminar(string $mensaje): never
{
    fwrite(STDERR, $mensaje."\n");
    exit(1);
}

/** @param array<string, int> $n */
function resumen(array $n): string
{
    $malos = $n['failures'] + $n['errors'];

    return "{$n['tests']} tests, {$n['assertions']} assertions, {$malos} fallas, {$n['skipped']} salteados";
}

function contarTestsDeLaSuite(): int
{
    exec(escapeshellarg(PHP_BINARY).' vendor/bin/pest --list-tests', $lineas, $codigo);
    $cantidad = count(preg_grep('/^\s*- /', $lineas) ?: []);
    if ($codigo !== 0 || $cantidad === 0) {
        terminar("No se pudo listar la suite entera:\n".implode("\n", array_slice($lineas, -15)));
    }

    return $cantidad;
}

/** @return list<string> */
function archivosDeTest(string $raiz): array
{
    $archivos = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$raiz}/tests", FilesystemIterator::SKIP_DOTS)) as $archivo) {
        if (str_ends_with($archivo->getFilename(), 'Test.php')) {
            $archivos[] = rutaRelativa($raiz, $archivo->getPathname());
        }
    }
    sort($archivos);

    return $archivos;
}

/** Pest anota "ruta::nombre del test" en el atributo file. */
function rutaRelativa(string $raiz, string $ruta): string
{
    return str_replace($raiz.'/', '', str_replace('\\', '/', explode('::', $ruta)[0]));
}

/**
 * Del más lento al más rápido, cada archivo al grupo menos cargado. Sin medición previa, pesa por su tamaño.
 *
 * @param  list<string>  $archivos
 * @param  array<string, float>  $tiempos
 * @return list<list<string>>
 */
function repartir(array $archivos, array $tiempos, int $grupos): array
{
    $peso = [];
    foreach ($archivos as $archivo) {
        $peso[$archivo] = $tiempos[$archivo] ?? filesize($archivo) / 1500;
    }
    arsort($peso);

    $reparto = array_fill(0, $grupos, []);
    $carga = array_fill(0, $grupos, 0.0);
    foreach ($peso as $archivo => $segundos) {
        $destino = (int) array_search(min($carga), $carga, true);
        $reparto[$destino][] = $archivo;
        $carga[$destino] += $segundos;
    }

    return array_values(array_filter($reparto));
}

/** @param list<string> $archivos */
function escribirConfig(string $raiz, string $destino, array $archivos, string $base): void
{
    $doc = new DOMDocument;
    $doc->load("{$raiz}/phpunit.xml");
    $xpath = new DOMXPath($doc);
    $doc->documentElement->setAttribute('bootstrap', "{$raiz}/vendor/autoload.php");
    foreach ($xpath->query('//source//directory') as $nodo) {
        $nodo->nodeValue = "{$raiz}/{$nodo->nodeValue}";
    }
    $xpath->query('//env[@name="DB_DATABASE"]')->item(0)->setAttribute('value', $base);

    $suites = $xpath->query('/phpunit/testsuites')->item(0);
    while ($suites->firstChild) {
        $suites->removeChild($suites->firstChild);
    }
    $suite = $doc->createElement('testsuite');
    $suite->setAttribute('name', 'grupo');
    foreach ($archivos as $archivo) {
        // Con separadores del sistema operativo: Pest busca el archivo por su ruta exacta.
        $suite->appendChild($doc->createElement('file', (string) realpath("{$raiz}/{$archivo}")));
    }
    $suites->appendChild($suite);
    $doc->save($destino);
}

function conectar(string $raiz): PDO
{
    require_once "{$raiz}/vendor/autoload.php";
    $env = is_file("{$raiz}/.env") ? Dotenv\Dotenv::parse((string) file_get_contents("{$raiz}/.env")) : [];
    $leer = static fn (string $clave, string $defecto): string => (string) (getenv($clave) ?: ($env[$clave] ?? $defecto));

    return new PDO(
        "mysql:host={$leer('DB_HOST', '127.0.0.1')};port={$leer('DB_PORT', '3306')}",
        $leer('DB_USERNAME', 'root'),
        $leer('DB_PASSWORD', ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
}
