import { createHmac } from 'node:crypto';
import assert from 'node:assert/strict';

export function totp(secret) {
    const bytes = [];
    let value = 0, bits = 0;
    for (const char of secret.trim().toUpperCase().replace(/=+$/, '')) {
        const digit = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'.indexOf(char);
        assert.ok(digit >= 0);
        value = (value << 5) | digit;
        bits += 5;
        if (bits >= 8) {
            bits -= 8;
            bytes.push((value >> bits) & 255);
        }
    }
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const digest = createHmac('sha1', Buffer.from(bytes)).update(counter).digest();
    return String((digest.readUInt32BE(digest.at(-1) & 15) & 0x7fffffff) % 1000000).padStart(6, '0');
}
