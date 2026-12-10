@php
    $targets = [
        'review' => 'atsauksmi',
        'discussion' => 'diskusijas tēmu',
        'discussion_message' => 'diskusijas ziņojumu',
        'user' => 'profilu',
        'list' => 'sarakstu',
    ];
    $reasons = [
        'spam' => 'Surogātpasts (spams)',
        'offensive' => 'Aizskarošs saturs',
        'inappropriate_image' => 'Nepiemērots attēls',
        'spoiler' => 'Spoileris',
        'other' => 'Cits',
    ];
    $results = [
        'delete_content' => ['Apstiprināta', 'Saturs ir dzēsts.'],
        'ban_author' => ['Apstiprināta', 'Satura autors ir bloķēts.'],
        'reject' => ['Noraidīta', 'Administrators pārkāpumu nekonstatēja.'],
    ];
    [$status, $consequence] = $results[$decision];
@endphp
<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tava sūdzība ir izskatīta</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background-color: #0a0a0a;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            padding: 40px 16px;
        }
        .wrapper {
            max-width: 480px;
            margin: 0 auto;
        }
        .logo {
            font-size: 13px;
            letter-spacing: 6px;
            color: #888;
            text-transform: uppercase;
            margin-bottom: 32px;
        }
        .card {
            background: #141414;
            border: 1px solid #2a2a2a;
            border-radius: 16px;
            padding: 40px;
        }
        .title {
            font-size: 20px;
            font-weight: 500;
            color: #f5f5f5;
            margin-bottom: 12px;
            letter-spacing: 0.02em;
        }
        .text {
            font-size: 14px;
            color: #aaa;
            line-height: 1.7;
            margin-bottom: 32px;
        }
        .divider {
            height: 1px;
            background: #2a2a2a;
            margin-bottom: 32px;
        }
        .decision-label {
            font-size: 10px;
            letter-spacing: 3px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .decision {
            font-size: 28px;
            font-weight: 300;
            letter-spacing: 2px;
            color: #ffffff;
            margin-bottom: 10px;
        }
        .consequence {
            font-size: 13px;
            color: #888;
        }
        .footer {
            margin-top: 28px;
            font-size: 12px;
            color: #444;
            line-height: 1.7;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="logo">GameSpace</div>
        <div class="card">
            <div class="title">Sveiks, {{ $username }}!</div>
            <p class="text">
                Tava {{ $date }} iesniegtā sūdzība par {{ $targets[$targetType] }}
                (iemesls: {{ $reasons[$reason] }}) ir izskatīta.
            </p>
            <div class="divider"></div>
            <div class="decision-label">Lēmums</div>
            <div class="decision">{{ $status }}</div>
            <p class="consequence">{{ $consequence }}</p>
        </div>
        <div class="footer">
            Paldies, ka palīdzi uzturēt kārtību kopienā!<br>
            &copy; 2026 GameSpace
        </div>
    </div>
</body>
</html>
