import test from 'node:test';
import assert from 'node:assert/strict';
import {centavos} from '../assets/js/pages/billing-rules.js';
test('money is parsed to integer centavos without decimal multiplication',()=>{assert.equal(centavos('123.45'),12345);assert.equal(centavos('0.01'),1);assert.equal(centavos('0'),0);assert.throws(()=>centavos('-1'));assert.throws(()=>centavos('1.005'));assert.throws(()=>centavos(''));});
