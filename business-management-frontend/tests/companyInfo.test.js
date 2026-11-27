import test from 'node:test';
import assert from 'node:assert/strict';
import { companyInfoForDocument } from '../src/utils/companyInfo.js';

test('requires an identified issuer rather than fabricating a company', () => {
  assert.throws(() => companyInfoForDocument(), /Configura la empresa/);
  assert.throws(() => companyInfoForDocument({ name: '  ' }), /Configura la empresa/);
});

test('uses the legal name before the commercial name', () => {
  const result = companyInfoForDocument({ razon_social: 'Empresa Legal', name: 'Nombre interno', nombre_comercial: 'Marca' });
  assert.equal(result.name, 'Empresa Legal');
});

test('does not leak issuer data from a previous document', () => {
  companyInfoForDocument({ name: 'Empresa A', nit: '101', email: 'a@example.test' });
  const result = companyInfoForDocument({ name: 'Empresa B' });
  assert.equal(result.name, 'Empresa B');
  assert.equal(result.taxId, '');
  assert.equal(result.email, '');
  assert.equal(result.address, '');
  assert.equal(result.phone, '');
});

test('preserves verification digit zero', () => {
  assert.equal(companyInfoForDocument({ name: 'Empresa', nit: '123', nit_dv: 0 }).taxId, 'NIT: 123-0');
});

test('does not invent a verification digit when it is missing', () => {
  assert.equal(companyInfoForDocument({ name: 'Empresa', nit: '123' }).taxId, 'NIT: 123');
});

test('keeps the software credit separate from the issuer', () => {
  const result = companyInfoForDocument({ name: 'Mi comercio', city: 'Cúcuta', department: 'Norte de Santander' });
  assert.equal(result.name, 'Mi comercio');
  assert.equal(result.website, 'Generado con SICOVIA ERP');
  assert.equal(result.city, 'Cúcuta, Norte de Santander');
});
