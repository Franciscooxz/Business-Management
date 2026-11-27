import api from '../axios';

// Solo operaciones utilizadas y expuestas por las rutas contables actuales.
export const accountingApi = {
  getPucTree: (params) => api.get('/accounting/puc/tree', { params }),
  getPucList: (params) => api.get('/accounting/puc', { params }),
  getPucAccount: (id) => api.get(`/accounting/puc/${id}`),
  createPucAccount: (data) => api.post('/accounting/puc', data),
  updatePucAccount: (id, data) => api.put(`/accounting/puc/${id}`, data),
  getVouchers: (params) => api.get('/accounting/vouchers', { params }),
  getVoucher: (id) => api.get(`/accounting/vouchers/${id}`),
  createVoucher: (data) => api.post('/accounting/vouchers', data),
  postVoucher: (id) => api.post(`/accounting/vouchers/${id}/post`),
  reverseVoucher: (id, data) => api.post(`/accounting/vouchers/${id}/reverse`, data),
};

export default accountingApi;
