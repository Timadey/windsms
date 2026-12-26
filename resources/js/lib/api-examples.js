const quote = (text) => `'${text.replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
/** Text with line breaks has to be in double quotes, where PHP also reads $ as a variable. */
const quoteLines = (text, php) => {
    const safe = text.replace(/\\/g, '\\\\').replace(/"/g, '\\"').replace(/\r/g, '\\r').replace(/\n/g, '\\n');

    return `"${php ? safe.replace(/\$/g, '\\$') : safe}"`;
};
const indent = (text, spaces) => text.replace(/\n/g, `\n${' '.repeat(spaces)}`);

/** A JSON value as PHP or Python source. */
function literal(value, words, open, close, arrow, depth = 0) {
    const pad = '    '.repeat(depth + 1);
    const end = '    '.repeat(depth);
    const next = (item) => literal(item, words, open, close, arrow, depth + 1);

    if (value === null) return words[2];
    if (typeof value === 'boolean') return words[value ? 0 : 1];
    if (typeof value === 'string') return /[\r\n]/.test(value) ? quoteLines(value, arrow === ' =>') : quote(value);
    if (Array.isArray(value)) return `[${value.map(next).join(', ')}]`;
    if (typeof value === 'object') {
        return `${open}\n${Object.entries(value).map(([key, item]) => `${pad}${quote(key)}${arrow} ${next(item)},`).join('\n')}\n${end}${close}`;
    }

    return String(value);
}

/** The same request in each language: [name, code]. */
export function examples({ method, url, body, key = 'wsk_test_your_key', idempotencyKey }) {
    const json = body && JSON.stringify(body, null, 2);
    const once = Boolean(idempotencyKey);

    const curl = [
        `curl ${method === 'GET' ? '' : `-X ${method} `}'${url}'`,
        `  -H 'Authorization: Bearer ${key}'`,
        once && `  -H 'Idempotency-Key: ${idempotencyKey}'`,
        json && `  -H 'Content-Type: application/json'`,
        json && `  -d '${json.replace(/'/g, "'\\''")}'`,
    ].filter(Boolean).join(' \\\n');

    const php = [
        `$response = (new GuzzleHttp\\Client)->request('${method}', ${quote(url)}, [`,
        `    'http_errors' => false,`,
        `    'headers' => [`,
        `        'Authorization' => 'Bearer ${key}',`,
        once && `        'Idempotency-Key' => '${idempotencyKey}',`,
        `    ],`,
        json && `    'json' => ${indent(literal(body, ['true', 'false', 'null'], '[', ']', ' =>'), 4)},`,
        `]);`,
        ``,
        `$result = json_decode($response->getBody(), true);`,
    ].filter((line) => line !== false && line !== undefined && line !== null).join('\n');

    const js = [
        `const response = await fetch(${quote(url)}, {`,
        method !== 'GET' && `  method: '${method}',`,
        `  headers: {`,
        `    Authorization: 'Bearer ${key}',`,
        once && `    'Idempotency-Key': '${idempotencyKey}',`,
        json && `    'Content-Type': 'application/json',`,
        `  },`,
        json && `  body: JSON.stringify(${indent(json, 2)}),`,
        `});`,
        ``,
        `const result = await response.json();`,
    ].filter((line) => line !== false && line !== undefined && line !== null).join('\n');

    const python = [
        `import requests`,
        ``,
        `response = requests.request(`,
        `    '${method}',`,
        `    ${quote(url)},`,
        `    headers={`,
        `        'Authorization': 'Bearer ${key}',`,
        once && `        'Idempotency-Key': '${idempotencyKey}',`,
        `    },`,
        json && `    json=${indent(literal(body, ['True', 'False', 'None'], '{', '}', ':'), 4)},`,
        `)`,
        ``,
        `result = response.json()`,
    ].filter((line) => line !== false && line !== undefined && line !== null).join('\n');

    return [['cURL', curl], ['PHP', php], ['JavaScript', js], ['Python', python]];
}
