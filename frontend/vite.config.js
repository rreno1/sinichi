import {defineConfig} from 'vite';
import tailwindcss from '@tailwindcss/vite';
const securityHeaders={
    'X-Content-Type-Options':'nosniff','X-Frame-Options':'DENY','Referrer-Policy':'no-referrer',
    'Permissions-Policy':'camera=(self), microphone=(self), geolocation=()',
    'Content-Security-Policy':"default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' blob: data:; media-src 'self' blob:; connect-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'",
    'Cache-Control':'no-store'
};
export default defineConfig({plugins:[tailwindcss()],server:{host:'localhost',proxy:{'/api':'http://localhost:8000','/sanctum':'http://localhost:8000'}},preview:{host:'localhost',headers:securityHeaders,proxy:{'/api':'http://localhost:8000','/sanctum':'http://localhost:8000'}}});
