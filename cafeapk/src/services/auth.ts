
interface AuthUser {
  id: number;
  phone: string;
  role: string;
  must_change_password: boolean;
}

export function getAuthToken(): string | null {
  return localStorage.getItem('cafe_token');
}

export function getAuthUser(): AuthUser | null {
  const user = localStorage.getItem('cafe_user');

  if (!user) {
    return null;
  }

  try {
    return JSON.parse(user) as AuthUser;
  } catch {
    return null;
  }
}

export function isAuthenticated(): boolean {
  return Boolean(getAuthToken() && getAuthUser());
}

export function mustChangePassword(): boolean {
  const user = getAuthUser();
  return user?.must_change_password === true;
}
