/** Checking a webhook's signature, by hand and with no library. */
export const verifyExamples = [
    ['PHP', `$body = file_get_contents('php://input'); // The raw body, before any parsing.
$id = $_SERVER['HTTP_WEBHOOK_ID'];
$time = $_SERVER['HTTP_WEBHOOK_TIMESTAMP'];
$secret = base64_decode(substr(getenv('WINDSMS_WEBHOOK_SECRET'), strlen('whsec_')));

$expected = 'v1,'.base64_encode(hash_hmac('sha256', "$id.$time.$body", $secret, true));
$matches = array_filter(
    explode(' ', $_SERVER['HTTP_WEBHOOK_SIGNATURE']),
    fn ($signature) => hash_equals($expected, $signature),
);

if (! $matches || abs(time() - (int) $time) > 300) {
    http_response_code(400);
    exit;
}

$event = json_decode($body, true);`],
    ['JavaScript', `import crypto from 'node:crypto';
import express from 'express';

const app = express();
const secret = Buffer.from(process.env.WINDSMS_WEBHOOK_SECRET.slice('whsec_'.length), 'base64');

// express.raw keeps the body exactly as it was signed.
app.post('/hooks/windsms', express.raw({ type: 'application/json' }), (req, res) => {
  const id = req.get('webhook-id');
  const time = req.get('webhook-timestamp');
  const expected = Buffer.from(
    'v1,' + crypto.createHmac('sha256', secret).update(\`\${id}.\${time}.\${req.body}\`).digest('base64'),
  );

  const matches = (req.get('webhook-signature') ?? '').split(' ').some((signature) => {
    const given = Buffer.from(signature);
    return given.length === expected.length && crypto.timingSafeEqual(given, expected);
  });

  if (!matches || Math.abs(Date.now() / 1000 - Number(time)) > 300) {
    return res.sendStatus(400);
  }

  const event = JSON.parse(req.body);
  res.sendStatus(200);
});`],
    ['Python', `import base64, hashlib, hmac, json, os, time
from flask import Flask, request

app = Flask(__name__)
secret = base64.b64decode(os.environ['WINDSMS_WEBHOOK_SECRET'].removeprefix('whsec_'))

@app.post('/hooks/windsms')
def windsms():
    body = request.get_data()  # The raw body, before any parsing.
    sent_at = request.headers['webhook-timestamp']
    signed = f"{request.headers['webhook-id']}.{sent_at}.".encode() + body
    expected = 'v1,' + base64.b64encode(hmac.new(secret, signed, hashlib.sha256).digest()).decode()

    matches = any(
        hmac.compare_digest(expected, signature)
        for signature in request.headers['webhook-signature'].split(' ')
    )

    if not matches or abs(time.time() - int(sent_at)) > 300:
        return '', 400

    event = json.loads(body)
    return '', 200`],
    ['Go', `func windsms(w http.ResponseWriter, r *http.Request) {
	body, _ := io.ReadAll(r.Body) // The raw body, before any parsing.
	id, sentAt := r.Header.Get("webhook-id"), r.Header.Get("webhook-timestamp")
	secret, _ := base64.StdEncoding.DecodeString(strings.TrimPrefix(os.Getenv("WINDSMS_WEBHOOK_SECRET"), "whsec_"))

	mac := hmac.New(sha256.New, secret)
	mac.Write([]byte(id + "." + sentAt + "." + string(body)))
	expected := "v1," + base64.StdEncoding.EncodeToString(mac.Sum(nil))

	matches := false
	for _, signature := range strings.Split(r.Header.Get("webhook-signature"), " ") {
		matches = matches || hmac.Equal([]byte(expected), []byte(signature))
	}

	seconds, _ := strconv.ParseInt(sentAt, 10, 64)
	if !matches || math.Abs(time.Since(time.Unix(seconds, 0)).Seconds()) > 300 {
		w.WriteHeader(http.StatusBadRequest)
		return
	}

	var event map[string]any
	json.Unmarshal(body, &event)
	w.WriteHeader(http.StatusOK)
}`],
];
