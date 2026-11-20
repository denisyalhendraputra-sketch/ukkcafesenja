
const API_BASE_URL = 'http://10.0.0.27:8000/api';

export interface LoginResponse {
  message: string;
  must_change_password: boolean;
  user: {
    id: number;
    phone: string;
    role: string;
    must_change_password: boolean;
  };
  token: string;
}


export interface RegisterResponse {
  message: string;
  user: {
    id: number;
    phone: string;
    role: string;
  };
}

export async function registerCustomer(
  phone: string,
  password: string,
  confirmPassword: string,
): Promise<RegisterResponse> {
  const response = await fetch(`${API_BASE_URL}/register`, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      phone,
      password,
      password_confirmation: confirmPassword,
    }),
  });

  const data = await response.json();

  if (!response.ok) {
    const validationMessages = data.errors
      ? Object.values(data.errors).flat().join('\n')
      : '';

    throw new Error(
      validationMessages || data.message || 'Pendaftaran gagal.',
    );
  }

  return data as RegisterResponse;
}


export interface Menu {
  id: number;
  kode_menu: string | null;
  nama_menu: string;
  deskripsi: string | null;
  harga_jual: number;
  kategori_menu_id: number | null;
  kategori_nama: string | null;
  stok_tersedia: boolean;
}

interface MenuResponse {
  message: string;
  data: Menu[];
}

export async function loginCustomer(
  phone: string,
  password: string,
): Promise<LoginResponse> {
  const response = await fetch(`${API_BASE_URL}/login`, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({ phone, password }),
  });

  const data = await response.json();

  if (!response.ok) {
    throw new Error(data.message || 'Login gagal.');
  }

  return data as LoginResponse;
}

export async function changeCustomerPassword(
  newPassword: string,
  token: string,
): Promise<void> {
  const response = await fetch(`${API_BASE_URL}/change-password`, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      Authorization: `Bearer ${token}`,
    },
    body: JSON.stringify({
      new_password: newPassword,
      new_password_confirmation: newPassword,
    }),
  });

  const data = await response.json();

  if (!response.ok) {
    throw new Error(data.message || 'Gagal mengganti password.');
  }
}

export async function getMenus(token: string): Promise<Menu[]> {
  const response = await fetch(`${API_BASE_URL}/menus`, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    },
  });

  const data = await response.json();

  if (!response.ok) {
    throw new Error(data.message || 'Gagal mengambil data menu.');
  }

  return (data as MenuResponse).data;

  
}

export async function logoutCustomer(token: string): Promise<void> {
  const response = await fetch(`${API_BASE_URL}/logout`, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    },
  });

  const data = await response.json();

  if (!response.ok) {
    throw new Error(data.message || 'Logout gagal.');
    
  }
}




export interface CheckoutItem {
  menu_id: number;
  jumlah: number;
}

export interface CheckoutResponse {
  message: string;
  data: {
    id: number;
    kode_antrean: string;
    nomor_meja: number;
    metode_pembayaran: string;
    status_pembayaran: string;
    status: string;
    subtotal: number;
    biaya_layanan: number;
    pajak: number;
    total: number;
    detail_pesanan: {
      id: number;
      menu_id: number;
      nama_menu: string;
      jumlah: number;
      harga_satuan: number;
      subtotal: number;
    }[];
  };
}

export async function checkoutCustomer(
  nomorMeja: number | null,
  metodePembayaran: 'Tunai' | 'QRIS',
  items: CheckoutItem[],
  token: string,
): Promise<CheckoutResponse> {
  const response = await fetch(`${API_BASE_URL}/orders`, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      Authorization: `Bearer ${token}`,
    },
    body: JSON.stringify({
      nomor_meja: nomorMeja,
      metode_pembayaran: metodePembayaran,
      items,
    }),
  });

  const data = await response.json();

  if (!response.ok) {
    const validationMessages = data.errors
      ? Object.values(data.errors).flat().join('\n')
      : '';

    throw new Error(
      validationMessages || data.message || 'Checkout gagal.',
    );
  }

  return data as CheckoutResponse;
}


export interface OrderDetail {
  id: number;
  menu_id: number;
  nama_menu: string;
  jumlah: number;
  harga_satuan: number;
  hpp_satuan: number;
  subtotal: number;
}

export interface CustomerOrder {
  id: number;
  kode_antrean: string;
  nomor_meja: number | null;
  metode_pembayaran: string;
  status_pembayaran: string;
  status: string;
  subtotal: number;
  biaya_layanan: number;
  pajak: number;
  total: number;
  created_at: string;
  detail_pesanan: OrderDetail[];
}

interface OrdersResponse {
  message: string;
  data: CustomerOrder[];
}

export async function getCustomerOrders(
  token: string,
): Promise<CustomerOrder[]> {
  const response = await fetch(`${API_BASE_URL}/orders`, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    },
  });

  const data = await response.json();

  if (!response.ok) {
    throw new Error(data.message || 'Gagal mengambil riwayat pesanan.');
  }

  return (data as OrdersResponse).data;
}
