<?php $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 · Faeyza Elektronik Service</title>
    <style>
        body { margin: 0; background: #f4f7fc; color: #1e2d47; font: 16px/1.55 "Segoe UI", Arial, sans-serif; }
        main { box-sizing: border-box; max-width: 42rem; margin: 12vh auto 2rem; padding: 0 1.25rem; }
        header { text-align: center; }
        .status { display: block; color: #0756b5; font-size: 3.5rem; line-height: 1; }
        h1 { margin: .75rem 0 .5rem; font-size: 1.75rem; }
        h2 { margin: 0 0 .5rem; font-size: 1.125rem; }
        p { margin: .5rem 0 0; }
        section { margin-top: 1.5rem; padding: 1.25rem; background: #fff; border: 1px solid #e2e8f2; border-radius: 14px; }
        pre { white-space: pre-wrap; overflow-wrap: anywhere; padding: .75rem; background: #f4f7fc; border-radius: 8px; }
    </style>
</head>
<body>
    <main>
        <header>
            <strong class="status">500</strong>
            <h1>Ada kendala pada sistem.</h1>
            <p>Silakan coba kembali.</p>
        </header>
        <section aria-labelledby="error-details">
            <h2 id="error-details">Detail error</h2>
            <p><?= $escape($summary) ?></p>
            <?php if ($showTechnicalDetails): ?>
                <pre><?= $escape(get_class($exception).': '.$exception->getMessage()."\n".$exception->getFile().':'.$exception->getLine()) ?></pre>
            <?php endif; ?>
            <p>Referensi kejadian <code><?= $escape($incident) ?></code></p>
        </section>
    </main>
</body>
</html>
