<?php
$pageTitle = 'Smart Waste System';

$role = $role ?? '';
$bodyClass = $role === 'admin'
    ? 'antialiased'
    : 'bg-slate-50 text-slate-900 antialiased';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            200: '#a7f3d0',
                            300: '#6ee7b7',
                            400: '#34d399',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                            900: '#064e3b'
                        }
                    },
                    boxShadow: {
                        glow: '0 0 20px rgba(16,185,129,0.35)'
                    },
                    fontFamily: {
                        display: ['"Space Grotesk"', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="<?php echo $bodyClass; ?>">
    <div class="min-h-screen p-4 md:p-6">
        <div class="mx-auto grid max-w-[1400px] gap-4 md:grid-cols-[250px_1fr]">
