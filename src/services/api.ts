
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
