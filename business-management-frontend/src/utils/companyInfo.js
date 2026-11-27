// Never fabricate the legal or contact details of a document issuer.
export function companyInfoForDocument(company) {
  const name = company?.razon_social || company?.name || company?.nombre_comercial;
  if (typeof name !== 'string' || !name.trim()) {
    throw new Error('Configura la empresa antes de generar documentos.');
  }
  const text = (value) => value == null ? '' : String(value);
  return {
    name: name.trim(),
    address: text(company.address),
    city: [company.city, company.department].filter(Boolean).join(', '),
    phone: text(company.phone),
    email: text(company.email),
    taxId: company.nit ? `NIT: ${company.nit}${company.nit_dv != null && company.nit_dv !== '' ? `-${company.nit_dv}` : ''}` : '',
    website: 'Generado con SICOVIA ERP',
  };
}
