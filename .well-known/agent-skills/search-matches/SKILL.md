# Search Matches

Search live and upcoming football matches by date, league, or team.

## Endpoint

```
GET /api?action=matches
```

## Parameters

| Parameter | Type   | Required | Description                        |
|-----------|--------|----------|------------------------------------|
| date      | string | No       | Date in YYYY-MM-DD format          |
| timezone  | string | No       | IANA timezone (e.g. Asia/Riyadh)   |

## Example

```bash
curl "https://hayyashoot.com/api?action=matches&date=2026-05-07"
```

## Response

Returns JSON with match data including team names, scores, status, and league info.
