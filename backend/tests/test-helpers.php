<?php

require_once __DIR__ . '/../includes/includes.php';
require_once __DIR__ . '/../includes/includes.php';

$testCases = [
    'teks biasa' => ['RuangAman', 'RuangAman'],
    'nilai null' => [null, ''],
    'karakter HTML khusus' => [
        '<script>alert("x")</script> & \'kutip\'',
        '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; &#039;kutip&#039;',
    ],
    'UTF-8 tidak valid' => ["\xB1", "\xEF\xBF\xBD"],
];

$failed = 0;

foreach ($testCases as $name => [$input, $expected]) {
    $actual = escape_html($input);

    if ($actual !== $expected) {
        fwrite(STDERR, "GAGAL: {$name}\n");
        $failed++;
        continue;
    }

    echo "LULUS: {$name}\n";
}

if ($failed > 0) {
    fwrite(STDERR, "{$failed} pengujian gagal.\n");
    exit(1);
}

echo count($testCases) . " pengujian lulus.\n";
