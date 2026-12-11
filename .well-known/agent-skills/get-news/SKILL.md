# Get News

Fetch the latest football news articles and match reports.

## Endpoint

```
GET /api?action=news
```

## Parameters

| Parameter | Type    | Required | Description                        |
|-----------|---------|----------|------------------------------------|
| limit     | integer | No       | Number of articles (default: 10)   |

## Example

```bash
curl "https://hayyashoot.com/api?action=news&limit=5"
```

## Response

Returns JSON with news articles including title, content, image, date, and source.
