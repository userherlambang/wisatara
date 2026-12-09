<?php
declare(strict_types=1);

/**
 * Extracts a single entry (e.g., 'xl/worksheets/sheet1.xml') from an .xlsx (ZIP) archive
 * without requiring PHP's ext-zip extension (uses core zlib when compressed).
 */
function extractXlsxEntry(string $xlsxPath, string $entryName, string $destPath): bool
{
    if (!is_file($xlsxPath)) {
        return false;
    }

    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($xlsxPath) === true) {
            $stream = $zip->getStream($entryName);
            if ($stream !== false) {
                $out = fopen($destPath, 'wb');
                stream_copy_to_stream($stream, $out);
                fclose($out);
                fclose($stream);
                $zip->close();
                return true;
            }
            $zip->close();
        }
    }

    $fp = fopen($xlsxPath, 'rb');
    if (!$fp) {
        return false;
    }

    $fileSize = filesize($xlsxPath);
    $searchLen = min($fileSize, 65557);
    fseek($fp, $fileSize - $searchLen);
    $tail = fread($fp, $searchLen);
    $eocdPos = strrpos($tail, "\x50\x4b\x05\x06");
    if ($eocdPos === false) {
        fclose($fp);
        return false;
    }

    $eocd = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($tail, $eocdPos + 4, 18));
    fseek($fp, $eocd['cdOffset']);

    $found = false;
    for ($i = 0; $i < $eocd['totalEntries']; $i++) {
        $hdr = fread($fp, 46);
        if (strlen($hdr) < 46 || substr($hdr, 0, 4) !== "\x50\x4b\x01\x02") {
            break;
        }
        $info = unpack(
            'vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset',
            substr($hdr, 4)
        );
        $name = $info['nameLen'] > 0 ? fread($fp, $info['nameLen']) : '';
        $skip = $info['extraLen'] + $info['commentLen'];
        if ($skip > 0) {
            fseek($fp, $skip, SEEK_CUR);
        }
        if ($name === $entryName) {
            fseek($fp, $info['localOffset']);
            $lhdr = fread($fp, 30);
            $linfo = unpack('vnameLen/vextraLen', substr($lhdr, 26, 4));
            fseek($fp, $linfo['nameLen'] + $linfo['extraLen'], SEEK_CUR);

            $compData = $info['compSize'] > 0 ? fread($fp, $info['compSize']) : '';
            if ($info['method'] === 0) {
                file_put_contents($destPath, $compData);
                $found = true;
            } elseif ($info['method'] === 8) {
                $raw = @gzinflate($compData);
                if ($raw !== false) {
                    file_put_contents($destPath, $raw);
                    $found = true;
                }
            }
            break;
        }
    }

    fclose($fp);
    return $found;
}
