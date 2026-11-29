
import type { Menu } from './api';

export interface CartItem {
  menu: Menu;
  quantity: number;
}

const CART_KEY = 'cafe_cart';

export function getCart(): CartItem[] {
  try {
    return JSON.parse(localStorage.getItem(CART_KEY) || '[]');
  } catch {
    return [];
  }
}

export function saveCart(cart: CartItem[]): void {
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
}

export function addToCart(menu: Menu): void {
  if (!menu.stok_tersedia) return;

  const cart = getCart();
  const existing = cart.find((item) => item.menu.id === menu.id);

  if (existing) {
    existing.quantity += 1;
  } else {
    cart.push({ menu, quantity: 1 });
  }

  saveCart(cart);
}

export function updateCartQuantity(
  menuId: number,
  quantity: number,
): void {
  const cart = getCart()
    .map((item) =>
      item.menu.id === menuId
        ? { ...item, quantity }
        : item,
    )
    .filter((item) => item.quantity > 0);

  saveCart(cart);
}

export function removeFromCart(menuId: number): void {
  saveCart(getCart().filter((item) => item.menu.id !== menuId));
}

export function clearCart(): void {
  localStorage.removeItem(CART_KEY);
}


