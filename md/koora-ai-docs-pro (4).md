# Haya Cloud APIs API Documentation

مرحباً بك في توثيق API الخاص بـ Haya Cloud APIs. يوفر هذا الـ API وصولاً فورياً لبيانات كرة القدم.

> **Endpoint:** `BASE URL https://your-domain.com/api/get`


## المصادقة (Authentication)

المصادقة مطلوبة لجميع طلبات الـ API. يمكنك التحقق باستخدام ترويسة HTTP مخصصة أو عبر معامل في الرابط.

```
X-API-Key: YOUR_API_KEY_HERE
```

مرر مفتاح الـ API باستخدام معامل api_key في الرابط.

```
GET /api/get?api_key=YOUR_API_KEY_HERE&action=matches
```

إذا كان مفتاح الـ API مفقوداً أو غير صالح، ستتلقى استجابة 401 Unauthorized.

```
{
  "status": "error",
  "message": "Unauthorized: Invalid API Key"
}
```

```
<?php

$apiKey = "YOUR_API_KEY";
$url    = "https://your-domain.com/api/get?action=matches";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        "X-API-Key: {$apiKey}"
    ],
]);

$response = curl_exec($ch);
curl_close($ch);
echo $response;

?>
```


## قائمة المباريات (Matches List)

> **Endpoint:** `GET ?action=matches&date=2026-02-21`

المعامل (Parameter) | النوع (Type) | مطلوب (Required) | الوصف (Description)
--- | --- | --- | ---
date | String | لا | صيغة YYYY-MM-DD (الافتراضي: تاريخ اليوم)

```
{
  "status": "success",
  "date": "2026-02-21",
  "count": 3,
  "data": [
    {
      "id": 1024,
      "home_team": "الأهلي",
      "away_team": "الزمالك",
      "home_score": 2,
      "away_score": 1,
      "match_status": "Finished",
      "match_time": "67'",
      "details_match_time": "13:45",
      "league_name": "الدوري المصري",
      "home_logo": "https://example.com/logos/ahly.png",
      "away_logo": "https://example.com/logos/zamalek.png",
      "league_logo": "https://example.com/logos/epl.png"
    },
    // ... more matches
  ]
}
```

```
<?php

$apiKey = "YOUR_API_KEY";
$date   = "2026-02-21";
$url    = "https://your-domain.com/api/get?action=matches&date={$date}";

// Initialize cURL
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        "X-API-Key: {$apiKey}",
        "Content-Type: application/json"
    ],
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $data = json_decode($response, true);

    foreach ($data['data'] as $match) {
        echo $match['home_team']
           . " vs "
           . $match['away_team']
           . " — "
           . $match['match_status']
           . "\n";
    }
} else {
    echo "Error: HTTP {$httpCode}\n";
    echo $response;
}

?>
```


## تفاصيل مباراة واحدة (Single Match)

> **Endpoint:** `GET ?action=match&id=1024`

المعامل (Parameter) | النوع (Type) | مطلوب (Required) | الوصف (Description)
--- | --- | --- | ---
id | Int | نعم | المعرف الفريد للمباراة
include_standings | Bool | لا | تضمين جدول الترتيب الدوري

```
{
  "status": "success",
  "data": {
    "id": 1024,
    "home_team": "الأهلي",
    "away_team": "الزمالك",
    "home_score": 2,
    "away_score": 1,
    "match_status": "Finished",
    "match_details": {
      "league_name": "الدوري المصري الممتاز",
      "league_logo": "https://example.com/league.png",
      "stadium": "استاد القاهرة الدولي",
      "channel": "OnTime Sports",
      "channel_logo": "https://example.com/channel.png",
      "referee": "محمود البنا",
      "match_time": "67'",
      "details_match_time": "13:45",
      "match_date": "2026-02-22"
    },
    "home_logo": "https://example.com/logos/ahly.png",
    "away_logo": "https://example.com/logos/zamalek.png",
    "lineup_home": "{\"formation\":\"4-3-3\",\"starting\":[...],\"substitutes\":[...]}",
    "lineup_away": "{\"formation\":\"4-4-2\",\"starting\":[...],\"substitutes\":[...]}",
    "events": [
      {
        "event_minute": "23",
        "event_type": "Goal",
        "player_name": "M. Salah",
        "player_name_ar": "محمد صلاح",
        "player_name_en": "Mohamed Salah"
      },
      // ... more events
    ],
    "standings": [ // only if include_standings=true
      {
        "team_name": "الأهلي",
        "played": 18,
        "won": 14,
        "drawn": 3,
        "lost": 1,
        "points": 45
      }
    ]
  }
}
```

```
<?php

$apiKey  = "YOUR_API_KEY";
$matchId = 1024;
$url     = "https://your-domain.com/api/get?action=match&id={$matchId}&include_standings=true";

// Initialize cURL
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        "X-API-Key: {$apiKey}",
        "Content-Type: application/json"
    ],
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $data = json_decode($response, true);
    $match = $data['data'];

    echo $match['home_team']
       . " {$match['home_score']} - {$match['away_score']} "
       . $match['away_team'] . "\n";

    // Display events
    if (isset($match['events'])) {
        foreach ($match['events'] as $event) {
            echo "  ⚽ {$event['event_minute']}' — {$event['player_name']}\n";
        }
    }
} else {
    echo "Error: HTTP {$httpCode}\n";
}

?>
```


## أحداث المباراة (Match Events)

> **Endpoint:** `GET ?action=match&id=1024 → events[]`

```
{
  "status": "success",
  "data": {
    "id": 1024,
    // ... match data ...
    "events": [
      {
        "event_minute": "23",
        "event_type": "Goal",
        "event_team": "home",
        "player_name": "M. Salah",
        "player_name_ar": "محمد صلاح",
        "player_name_en": "Mohamed Salah"
      },
      {
        "event_minute": "38",
        "event_type": "Yellow Card",
        "event_team": "away",
        "player_name": "A. Hegazy",
        "player_name_ar": "أحمد حجازي",
        "player_name_en": "Ahmed Hegazy"
      },
      {
        "event_minute": "60",
        "event_type": "Substitution",
        "event_team": "home",
        "player_name": "H. El Shahat",
        "player_name_secondary": "M. Sherif",
        "player_name_secondary_ar": "مروان محسن"
      },
      {
        "event_minute": "78",
        "event_type": "Red Card",
        "event_team": "away",
        "player_name": "K. Hafez",
        "player_name_ar": "كريم حافظ",
        "player_name_en": "Karim Hafez"
      }
    ]
  }
}
```

```
<?php

$apiKey  = "YOUR_API_KEY";
$matchId = 1024;
$url     = "https://your-domain.com/api/get?action=match&id={$matchId}";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: {$apiKey}"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data  = json_decode($response, true);
$match = $data['data'];

if (isset($match['events'])) {
    foreach ($match['events'] as $event) {
        $icon = match($event['event_type']) {
            'Goal'         => '⚽',
            'Yellow Card'  => '🟨',
            'Red Card'     => '🟥',
            'Substitution' => '🔄',
            default        => '📌',
        };

        $player = $event['player_name_ar'] ?? $event['player_name'];
        echo "{$icon} {$event['event_minute']}' — {$player}\n";
    }
} else {
    echo "No events available for this match.\n";
}

?>
```


## تشكيلات الفريق (Match Lineups)

> **Endpoint:** `GET ?action=match&id=1024 → lineup_home / lineup_away`

```
{
  "formation": "4-2-3-1",
  "team_name_ar": "إيفرتون",
  "team_name_en": "Everton",
  "team_logo": "https://cdn.sportfeeds.io/.../medium/team.png",
  "coach": "ديفيد مويس",
  "coach_ar": "ديفيد مويس",
  "coach_en": "David Moyes",
  "coach_image": "https://cdn.sportfeeds.io/.../medium/12345.png",
  "starting": [
    {
      "name": "جوردان بيكفورد",
      "name_ar": "جوردان بيكفورد",
      "name_en": "Jordan Pickford",
      "number": 1,
      "position": { "x": 50, "y": 12 },
      "position_en": null,
      "id": "e8dina16u5kt5ho4u5igtmimt",
      "image": "https://cdn.sportfeeds.io/.../medium/e8dina...png",
      "is_captain": false,
      "events": []
    },
    {
      "name": "ناتان باترسون",
      "number": 2,
      "position": { "x": 13, "y": 38 },
      "is_captain": false,
      // ...
    },
    // ... 9 more starting players
  ],
  "substitutes": [
    {
      "name": "M. Sherif",
      "name_ar": "محمد شريف",
      "name_en": "Mohamed Sherif",
      "number": 9,
      "image": "https://cdn.sportfeeds.io/.../medium/54321.png"
    },
    // ... more substitutes
  ],
  "injuries": [
    {
      "name": "جاك جريليش",
      "name_ar": "جاك جريليش",
      "name_en": "Jack Grealish",
      "reason": null,
      "image": "https://cdn.sportfeeds.io/.../medium/abc.png"
    }
  ],
  "suspensions": [
    {
      "name": "جيك أوبراين",
      "name_ar": "جيك أوبراين",
      "reason": null,
      "image": "https://cdn.sportfeeds.io/.../medium/default.png"
    }
  ]
}
```

```
<?php

$apiKey  = "YOUR_API_KEY";
$matchId = 1024;
$url     = "https://your-domain.com/api/get?action=match&id={$matchId}";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: {$apiKey}"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data  = json_decode($response, true);
$match = $data['data'];

// Decode home lineup
$homeLineup = json_decode($match['lineup_home'], true);

echo "📋 Formation: {$homeLineup['formation']}\n";
echo "🧑‍💼 Coach: {$homeLineup['coach']}\n\n";

// Starting XI
echo "⭐ Starting XI:\n";
foreach ($homeLineup['starting'] as $player) {
    $name = $player['name_ar'] ?? $player['name'];
    $pos  = "x:{$player['position']['x']}, y:{$player['position']['y']}";
    echo "  #{$player['number']} {$name} ({$pos})\n";
}

// Substitutes
if (!empty($homeLineup['substitutes'])) {
    echo "\n🔄 Substitutes:\n";
    foreach ($homeLineup['substitutes'] as $player) {
        $name = $player['name_ar'] ?? $player['name'];
        echo "  #{$player['number']} {$name}\n";
    }
}

// Injuries
if (!empty($homeLineup['injuries'])) {
    echo "\n🏥 Injuries:\n";
    foreach ($homeLineup['injuries'] as $player) {
        echo "  ❌ {$player['name']}\n";
    }
}

// Suspensions
if (!empty($homeLineup['suspensions'])) {
    echo "\n🟥 Suspensions:\n";
    foreach ($homeLineup['suspensions'] as $player) {
        echo "  🚫 {$player['name']}\n";
    }
}

?>
```


## إحصائيات المباراة (Match Stats)

> **Endpoint:** `GET ?action=match&id=1024 → statistics_data`

```

```

```
<?php

$apiKey  = "YOUR_API_KEY";
$matchId = 1024;
$url     = "https://your-domain.com/api/get?action=match&id={$matchId}";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: {$apiKey}"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data  = json_decode($response, true);
$match = $data['data'];

// Decode statistics
$stats = json_decode($match['statistics_data'], true);

// Categories: summary, attacking, passing, defence, discipline
$categories = [
    'summary'    => '📊 Summary',
    'attacking'  => '⚽ Attacking',
    'passing'    => '🎯 Passing',
    'defence'    => '🛡️ Defence',
    'discipline' => '🟨 Discipline',
];

foreach ($categories as $key => $title) {
    if (!empty($stats[$key])) {
        echo "\n{$title}\n";
        foreach ($stats[$key] as $stat) {
            echo str_pad($stat['type'], 22)
               . str_pad($stat['teamA'], 8)
               . $stat['teamB'] . "\n";
        }
    }
}

?>
```


## المواجهات السابقة (Previous Meetings)

تاريخ المواجهات المباشرة والنتائج السابقة بين الفريقين.

> **Endpoint:** `GET ?action=match&id=1024 → previous_meetings`

```
{
  "h2h": {
    "matches": [
      { "date": "2025-11-22", "home_team": "نابولي", "away_team": "أتلانتا", "score_home": 3, "score_away": 1, "status": "Finished" },
      // ... 4 more matches
    ],
    "stats": { "teamAWins": 1, "teamBWins": 4, "draws": 0, "teamAGoals": 6, "teamBGoals": 12 }
  },
  "teamA": {
    "results": [
      { "home_team": "دورتموند", "away_team": "أتلانتا", "score_home": 2, "score_away": 0, "result": "LOSE" }
    ],
    "stats": { "wins": 3, "draws": 1, "losses": 1 }
  },
  "teamB": {
    "results": [
      { "home_team": "نابولي", "away_team": "روما", "score_home": 2, "score_away": 2, "result": "DRAW" }
    ],
    "stats": { "wins": 2, "draws": 2, "losses": 1 }
  }
}
```

```
<?php

$apiKey  = "YOUR_API_KEY";
$matchId = 1024;
$url     = "https://your-domain.com/api/get?action=match&id={$matchId}";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: {$apiKey}"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data  = json_decode($response, true);
$h2hData = $data['data']['previous_meetings'];

if ($h2hData) {
    // 1. Head to Head Matches
    echo "🤝 H2H Matches:\n";
    foreach ($h2hData['h2h']['matches'] as $m) {
        echo "  {$m['date']}: {$m['home_team']} {$m['score_home']} - {$m['score_away']} {$m['away_team']}\n";
    }

    // 2. Team A (Home) Last Results
    echo "\n🏠 Team A Last Results:\n";
    foreach ($h2hData['teamA']['results'] as $r) {
        echo "  {$r['result']}: {$r['home_team']} {$r['score_home']} - {$r['score_away']} {$r['away_team']}\n";
    }
}

?>
```


## جدول الترتيب (Standings)

> **Endpoint:** `GET ?action=standings&match_id=1024`

```
{
  "status": "success",
  "match_id": "1024",
  "data": [
    {
      "rank": 1,
      "team": "ليفربول",
      "team_name": "ليفربول",
      "played": 26,
      "won": 20,
      "drawn": 4,
      "lost": 2,
      "goals_for": 60,
      "goals_against": 22,
      "goal_diff": 38,
      "points": 64
    },
    {
      "rank": 2,
      "team": "أرسنال",
      "played": 26,
      "won": 17,
      "drawn": 6,
      "lost": 3,
      "goals_for": 52,
      "goals_against": 24,
      "goal_diff": 28,
      "points": 57
    },
    // ... more teams
  ]
}
```

```
{
  "status": "success",
  "count": 2,
  "data": [
    {
      "league_name": "الدوري الإنجليزي الممتاز",
      "league_name_ar": "الدوري الإنجليزي الممتاز",
      "league_name_en": "Premier League",
      "league_logo": "https://cdn.sportfeeds.io/.../premier-league.png",
      "standings_updated_at": "2026-02-22 08:00:00",
      "standings": [
        { "rank": 1, "team": "ليفربول", "played": 26, "points": 64, ... },
        { "rank": 2, "team": "أرسنال", "played": 26, "points": 57, ... },
        // ... 18 more teams
      ]
    },
    // ... more leagues
  ]
}
```

```
<?php

$url = "https://your-domain.com/api/get?action=leagues_standings";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: YOUR_API_KEY"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

foreach ($data['data'] as $league) {
    $name = $league['league_name_en'] ?? $league['league_name'];
    echo "🏆 {$name}\n";
    echo str_pad("#", 4) . str_pad("Team", 20)
       . str_pad("P", 5) . str_pad("W", 5)
       . str_pad("D", 5) . str_pad("L", 5)
       . "Pts\n";

    foreach ($league['standings'] as $row) {
        $team = $row['team_name'] ?? $row['team'];
        echo str_pad($row['rank'], 4)
           . str_pad(team, 20)
           . str_pad($row['played'], 5)
           . str_pad($row['won'], 5)
           . str_pad($row['drawn'], 5)
           . str_pad($row['lost'], 5)
           . $row['points'] . "\n";
    }
    echo "\n";
}

?>
```


## قائمة الترتيب العام (Leagues Standings List)

> **Endpoint:** `GET ?action=leagues_standings`

```
{
  "status": "success",
  "count": 2,
  "data": [
    {
      "league_name": "الدوري الإنجليزي الممتاز",
      "league_logo": "https://example.com/epl.png",
      "standings": [
        { "rank": 1, "team": "ليفربول", "points": 64 },
        { "rank": 2, "team": "أرسنال", "points": 62 }
        // ...
      ]
    },
    {
      "league_name": "الدوري الإسباني",
      "league_logo": "https://example.com/laliga.png",
      "standings": [
        { "rank": 1, "team": "ريال مدريد", "points": 70 }
        // ...
      ]
    }
  ]
}
```

```
<?php

$url = "https://your-domain.com/api/get?action=leagues_standings";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: YOUR_API_KEY"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

foreach ($data['data'] as $league) {
    echo "🏆 {$league['league_name']}\n";
    foreach ($league['standings'] as $pos) {
        echo "  {$pos['rank']}. {$pos['team']} ({$pos['points']} pts)\n";
    }
    echo "-------------------\n";
}

?>
```


## البث المباشر (Live Broadcast)

> **Endpoint:** `GET ?action=live_stream&id=1024`

```
{
  "status": "success",
  "data": {
    "id": 1024,
    "home_team": "الأهلي",
    "away_team": "الزمالك",
    // ... other match data ...
    "live_iframe": "<iframe src='https://player.example.com/embed/xyz' ...></iframe>"
  }
}
```

```
// ✅ Success Response
{
  "status": "success",
  "iframe": "<iframe src='https://player.example.com/embed/xyz' width='100%' height='500' allowfullscreen></iframe>",
  "source": "server-proxy"
}

// ❌ Error Response
{
  "status": "error",
  "message": "Live stream not found"
}
```

```
<?php

$matchId = 1024;
$url     = "https://your-domain.com/api/get?action=live_stream&id={$matchId}";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: YOUR_API_KEY"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if ($data['status'] === 'success') {
    // Embed the iframe directly in your HTML
    echo "<div class='live-player'>";
    echo $data['iframe'];
    echo "</div>";
    echo "Source: {$data['source']}\n";
} else {
    echo "❌ {$data['message']}\n";
}

?>
```


## قائمة الدوريات (Leagues List)

> **Endpoint:** `GET ?action=leagues`

```
{
  "status": "success",
  "count": 3,
  "data": [
    {
      "id": 1,
      "name": "الدوري الإنجليزي الممتاز",
      "name_ar": "الدوري الإنجليزي الممتاز",
      "name_en": "Premier League",
      "logo_url": "https://cdn.sportfeeds.io/.../premier-league.png",
      "country": "England",
      "is_active": 1
    },
    {
      "id": 2,
      "name": "الدوري الإسباني",
      "name_ar": "الدوري الإسباني",
      "name_en": "La Liga",
      "logo_url": "https://cdn.sportfeeds.io/.../la-liga.png",
      "country": "Spain",
      "is_active": 1
    },
    // ... more leagues
  ]
}
```

```
<?php

$url = "https://your-domain.com/api/get?action=leagues";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: YOUR_API_KEY"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

echo "🏆 Leagues ({$data['count']}):\n\n";

foreach ($data['data'] as $league) {
    $name    = $league['name_en'] ?? $league['name'];
    $country = $league['country'] ?? 'N/A';
    $status  = $league['is_active'] ? '✅' : '❌';
    echo "  {$status} {$name} ({$country})\n";
}

?>
```


## قائمة الدول (Countries List)

> **Endpoint:** `GET ?action=countries`

```
{
  "status": "success",
  "count": 2,
  "data": [
    {
      "id": 1,
      "name": "Egypt",
      "name_ar": "مصر",
      "name_en": "Egypt",
      "logo_url": "https://cdn.sportfeeds.io/.../egypt.png",
      "is_active": 1,
      "activated_at": "2026-02-21 10:00:00"
    },
    {
      "id": 2,
      "name": "Spain",
      "name_ar": "إسبانيا",
      "name_en": "Spain",
      "logo_url": "https://cdn.sportfeeds.io/.../spain.png",
      "is_active": 1,
      "activated_at": "2026-02-21 10:05:00"
    }
  ]
}
```

```
<?php

$apiKey = "YOUR_API_KEY";
$url    = "https://your-domain.com/api/get?action=countries";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: {$apiKey}"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if ($data['status'] === 'success') {
    echo "🌍 Available Countries (" . $data['count'] . "):\n\n";
    foreach ($data['data'] as $country) {
        $name   = $country['name_ar'] ?: $country['name'];
        $status = $country['is_active'] ? "✅" : "❌";
        echo "{$status} " . $name . " (Code: " . $country['id'] . ")\n";
    }
}

?>
```


## البحث عن اللاعبين (Players Search)

> **Endpoint:** `GET ?action=players&search=Messi`

> **Endpoint:** `GET ?action=players&team_id=102`

المعامل (Parameter) | النوع (Type) | مطلوب (Required) | الوصف (Description)
--- | --- | --- | ---
team_id | Int | لا | تصفية اللاعبين حسب معرف الفريق
search | String | لا | البحث عن لاعب بالاسم (يدعم العربية/الإنجليزية)

```
{
  "status": "success",
  "count": 1,
  "total": 1,
  "data": [
    {
      "id": 501,
      "name": "Lionel Messi",
      "name_ar": "ليونيل ميسي",
      "name_en": "Lionel Messi",
      "position": "Forward",
      "number": "10",
      "image_url": "https://cdn.sportfeeds.io/.../messi.png",
      "team_id": 102,
      "team_name": "Inter Miami",
      "team_logo": "https://cdn.sportfeeds.io/.../inter-miami.png"
    }
  ]
}
```

```
<?php

$apiKey = "YOUR_API_KEY";
$query  = urlencode("Messi");
$url    = "https://your-domain.com/api/get?action=players&search={$query}";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["X-API-Key: {$apiKey}"],
]);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if ($data['status'] === 'success') {
    echo "Found " . $data['count'] . " matching players:\n\n";
    foreach ($data['data'] as $player) {
        $name = $player['name_ar'] ?: $player['name'];
        echo "🏃 " . $name . " (#{$player['number']} | {$player['position']})\n";
        echo "🏟️ Team: {$player['team_name']}\n\n";
    }
}

?>
```


## الأخبار (News)

> **Endpoint:** `GET ?action=news&limit=10`

> **Endpoint:** `GET ?action=news_details&id=123`

```
{
  "status": "success",
  "count": 1,
  "data": [
    {
      "id": 123,
      "title": "مانشستر سيتي يواجه ريال مدريد في قمة مرتقبة",
      "title_en": "Manchester City faces Real Madrid in anticipated clash",
      "image": "https://example.com/news/city-madrid.jpg",
      "date": "2026-02-22 10:00:00"
    }
  ]
}
```

```
{
  "status": "success",
  "data": {
    "id": 123,
    "title": "...",
    "body": "<p>تفاصيل الخبر بالكامل هنا...</p>",
    "body_en": "<p>Full article content in English...</p>",
    // ... other fields
  }
}
```

```
<?php

$apiKey = "YOUR_API_KEY";

// 1. Fetch Latest News
$listUrl = "https://your-domain.com/api/get?action=news&limit=5";
$ch = curl_init($listUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-API-Key: {$apiKey}"]);
$newsList = json_decode(curl_exec($ch), true);
curl_close($ch);

foreach ($newsList['data'] as $item) {
    echo "📰 " . $item['title'] . " (ID: " . $item['id'] . ")\n";
    
    // 2. Fetch specific details if needed
    // $detailUrl = "https://your-domain.com/api/get?action=news_details&id=" . $item['id'];
}

?>
```


