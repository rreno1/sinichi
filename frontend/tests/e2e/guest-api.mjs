import { createServer } from 'node:http';

const origin = process.env.E2E_FRONTEND_ORIGIN || 'http://localhost:4173';
const endpoint = new URL(process.env.E2E_API_ORIGIN || 'http://localhost:8000');

// Synthetic guest-only response; never exposes a user or permits mutation.
createServer((request, response) => {
    if (request.method !== 'GET' || request.url !== '/api/me') {
        response.writeHead(404).end();
        return;
    }
    response.writeHead(401, {
        'Content-Type': 'application/json',
        'Access-Control-Allow-Origin': origin,
        'Access-Control-Allow-Credentials': 'true',
    }).end(JSON.stringify({ message: 'Unauthenticated.' }));
}).listen(Number(endpoint.port), endpoint.hostname);
