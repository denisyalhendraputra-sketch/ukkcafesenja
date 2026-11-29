import type { Menu } from './api';

export interface CartItem {
  menu: Menu;
  quantity: number;
}

const CART_KEY = 'cafe_cart';
const CART_EVENT = 'cafe-cart-updated';

export function getCart(): CartItem[] {
  try {
    const savedCart = localStorage.getItem(CART_KEY);
    return savedCart ? JSON.parse(savedCart) : [];
  } catch {
    return [];
  }
}

export function saveCart(cart: CartItem[]): void {
  localStorage.setItem(CART_KEY, JSON.stringify(cart));

  // Memberi tahu halaman lain bahwa keranjang berubah
  window.dispatchEvent(new Event(CART_EVENT));
}

export function addToCart(menu: Menu): void {
  if (!menu.stok_tersedia) return;

  const cart = getCart();
  const existing = cart.find((item) => item.menu.id === menu.id);

  if (existing) {
    existing.quantity += 1;
  } else {
    cart.push({
      menu,
      quantity: 1,
    });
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
  const cart = getCart().filter(
    (item) => item.menu.id !== menuId,
  );

  saveCart(cart);
}

export function clearCart(): void {
  localStorage.removeItem(CART_KEY);
  window.dispatchEvent(new Event(CART_EVENT));
}