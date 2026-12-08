<?php

declare(strict_types=1);

/**
 * Minimal .zip writer and reader in plain PHP.
 *
 * Used for backups so they work even where PHP's zip extension is not
 * switched on (the portable package and some XAMPP installs). The files it
 * writes open normally in Windows Explorer. Reading supports the two
 * methods every zip tool uses: stored and deflated.
 */
class SimpleZip
{
    /** @var array<int, array{name:string, crc:int, csize:int, size:int, method:int, offset:int, time:int, date:int}> */
    private array $entries = [];
    /** @var resource */
    private $fh;
    private int $offset = 0;

    public function __construct(string $path)
    {
        $fh = fopen($path, 'wb');
        if ($fh === false) {
            throw new RuntimeException("Cannot create $path");
        }
        $this->fh = $fh;
    }

    public function addFromString(string $name, string $data): void
    {
        $name   = str_replace('\\', '/', $name);
        $crc    = crc32($data);
        $size   = strlen($data);
        $method = 0;
        $body   = $data;
        if (function_exists('gzdeflate') && $size > 0) {
            $deflated = gzdeflate($data, 6);
            if ($deflated !== false && strlen($deflated) < $size) {
                $method = 8;
                $body   = $deflated;
            }
        }
        [$time, $date] = self::dosTime(time());

        $header = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, $method, $time, $date, $crc, strlen($body), $size, strlen($name), 0);
        fwrite($this->fh, $header . $name);
        fwrite($this->fh, $body);

        $this->entries[] = [
            'name' => $name, 'crc' => $crc, 'csize' => strlen($body), 'size' => $size,
            'method' => $method, 'offset' => $this->offset, 'time' => $time, 'date' => $date,
        ];
        $this->offset += strlen($header) + strlen($name) + strlen($body);
    }

    public function addFile(string $path, string $name): void
    {
        $data = file_get_contents($path);
        if ($data === false) {
            throw new RuntimeException("Cannot read $path");
        }
        $this->addFromString($name, $data);
    }

    public function close(): void
    {
        $cd = '';
        foreach ($this->entries as $e) {
            $cd .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, $e['method'], $e['time'], $e['date'],
                    $e['crc'], $e['csize'], $e['size'], strlen($e['name']), 0, 0, 0, 0, 0, $e['offset'])
                 . $e['name'];
        }
        $count = count($this->entries);
        fwrite($this->fh, $cd);
        fwrite($this->fh, pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($cd), $this->offset, 0));
        fclose($this->fh);
    }

    /**
     * Read every file in a zip.
     *
     * @return array<string, string> name => contents (folders are skipped)
     */
    public static function extractAll(string $path, int $maxTotalBytes = 500_000_000): array
    {
        $data = file_get_contents($path);
        if ($data === false || strlen($data) < 22) {
            throw new RuntimeException('The file is not a valid zip file.');
        }
        $eocd = strrpos($data, "PK\x05\x06");
        if ($eocd === false) {
            throw new RuntimeException('The file is not a valid zip file.');
        }
        $end   = unpack('Vsig/vdisk/vcddisk/vdiskcount/vcount/Vcdsize/Vcdoffset', substr($data, $eocd, 20));
        $pos   = $end['cdoffset'];
        $files = [];
        $total = 0;

        for ($n = 0; $n < $end['count']; $n++) {
            if (substr($data, $pos, 4) !== "PK\x01\x02") {
                throw new RuntimeException('The zip file is damaged.');
            }
            $h = unpack('Vsig/vmade/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vnamelen/vextralen/vcommentlen/vdisk/vinternal/Vexternal/Voffset',
                substr($data, $pos, 46));
            $name = substr($data, $pos + 46, $h['namelen']);
            $pos += 46 + $h['namelen'] + $h['extralen'] + $h['commentlen'];

            if (substr($name, -1) === '/') {
                continue; // folder entry
            }
            if ($h['flags'] & 0x1) {
                throw new RuntimeException('Password-protected zip files are not supported.');
            }
            $local = unpack('Vsig/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vnamelen/vextralen',
                substr($data, $h['offset'], 30));
            if ($local['sig'] !== 0x04034b50) {
                throw new RuntimeException('The zip file is damaged.');
            }
            $start = $h['offset'] + 30 + $local['namelen'] + $local['extralen'];
            $raw   = substr($data, $start, $h['csize']);

            if ($h['method'] === 0) {
                $content = $raw;
            } elseif ($h['method'] === 8) {
                $content = @gzinflate($raw);
                if ($content === false) {
                    throw new RuntimeException("Could not unpack $name from the zip file.");
                }
            } else {
                throw new RuntimeException("Unsupported compression for $name. Re-create the zip with Windows \"Send to > Compressed folder\".");
            }
            if ((crc32($content) & 0xFFFFFFFF) !== ($h['crc'] & 0xFFFFFFFF)) {
                throw new RuntimeException("$name in the zip file is damaged.");
            }
            $total += strlen($content);
            if ($total > $maxTotalBytes) {
                throw new RuntimeException('The zip file is too large to restore.');
            }
            $files[str_replace('\\', '/', $name)] = $content;
        }
        return $files;
    }

    private static function dosTime(int $ts): array
    {
        $d = getdate($ts);
        if ($d['year'] < 1980) {
            return [0, (1 << 5) | 1];
        }
        $time = ($d['hours'] << 11) | ($d['minutes'] << 5) | intdiv($d['seconds'], 2);
        $date = (($d['year'] - 1980) << 9) | ($d['mon'] << 5) | $d['mday'];
        return [$time, $date];
    }
}
