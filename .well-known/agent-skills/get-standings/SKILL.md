# Get Standings

Retrieve league standings and team rankings for major football leagues.

## Endpoint

```
GET /api?action=leagues_standings
```

## Parameters

| Parameter | Type   | Required | Description            |
|-----------|--------|----------|------------------------|
| id        | string | Yes      | League identifier      |

## Example

```bash
curl "https://hayyashoot.com/api?action=leagues_standings&id=152"
```

## Response

Returns JSON with team standings including position, points, wins, draws, losses, and goal difference.
