
import {
  IonContent,
  IonPage,
  IonIcon,
  IonTabBar,
  IonTabButton,
  IonLabel,
  IonSegment,
  IonSegmentButton,
  IonButton,
  IonSpinner,
  useIonViewWillEnter,
} from '@ionic/react';
import {
  homeOutline,
  cafeOutline,
  receiptOutline,
  cartOutline,
  documentTextOutline,
  addOutline,
  removeOutline,
  trashOutline,
  refreshOutline,
} from 'ionicons/icons';
import { useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';

import {
  getCustomerOrders,
  type CustomerOrder,
} from '../services/api';
import { getAuthToken } from '../services/auth';
import {
  getCart,
  updateCartQuantity,
  removeFromCart,
  type CartItem,
} from '../services/cart';

import './YourOrder.css';

const YourOrder: React.FC = () => {
  const navigate = useNavigate();

  const [activeTab, setActiveTab] = useState('cart');
  const [cart, setCart] = useState<CartItem[]>(() => getCart());
  // Memperbarui keranjang setiap kali isi localStorage berubah
    useEffect(() => {
      const refreshCart = () => {
        setCart(getCart());
      };

      window.addEventListener('cafe-cart-updated', refreshCart);

      return () => {
        window.removeEventListener('cafe-cart-updated', refreshCart);
      };
    }, []);
      
  // Memuat ulang keranjang setiap halaman dibuka
        useIonViewWillEnter(() => {
          setCart(getCart());
        });

  const [orders, setOrders] = useState<CustomerOrder[]>([]);
  const [loadingOrders, setLoadingOrders] = useState(false);
  const [orderError, setOrderError] = useState('');

  const formatPrice = (price: number) =>
    `Rp ${Number(price || 0).toLocaleString('id-ID')}`;

  const formatOrderDate = (date: string) => {
    if (!date) return '-';

    const parsedDate = new Date(date);

    if (Number.isNaN(parsedDate.getTime())) return '-';

    return parsedDate.toLocaleString('id-ID', {
      day: '2-digit',
      month: 'long',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      hour12: false,
    });
  };

  const fetchOrders = useCallback(async () => {
    const token = getAuthToken();

    if (!token) {
      setOrderError('Sesi login tidak ditemukan. Silakan login kembali.');
      return;
    }

    setLoadingOrders(true);
    setOrderError('');

    try {
      const data = await getCustomerOrders(token);
      setOrders(data);
    } catch (error) {
      setOrderError(
        error instanceof Error
          ? error.message
          : 'Gagal mengambil riwayat pesanan.',
      );
    } finally {
      setLoadingOrders(false);
    }
  }, []);

  const handleTabChange = (selectedTab: string) => {
    setActiveTab(selectedTab);

    if (selectedTab === 'receipt') {
      void fetchOrders();
    }
  };

  const refreshCart = () => {
    setCart(getCart());
  };

  const handleQuantity = (menuId: number, quantity: number) => {
    updateCartQuantity(menuId, quantity);
    refreshCart();
  };

  const handleRemove = (menuId: number) => {
    removeFromCart(menuId);
    refreshCart();
  };

  const subtotal = cart.reduce(
    (total, item) =>
      total + Number(item.menu.harga_jual) * item.quantity,
    0,
  );

  return (
    <IonPage>
      <IonContent fullscreen className="order-content">
        <div className="order-container">
          <header className="order-header">
            <h2>Your Order</h2>
          </header>

          <IonSegment
            value={activeTab}
            onIonChange={(event) =>
              handleTabChange(event.detail.value as string)
            }
            className="order-segment"
          >
            <IonSegmentButton value="cart">
              <IonIcon icon={cartOutline} />
              <IonLabel>Cart</IonLabel>
            </IonSegmentButton>

            <IonSegmentButton value="receipt">
              <IonIcon icon={documentTextOutline} />
              <IonLabel>Queue Receipt</IonLabel>
            </IonSegmentButton>
          </IonSegment>

          {activeTab === 'cart' && (
          <section className="order-section">
            <div className="receipt-heading">
              <div>
                <h3>Shopping Cart</h3>
                <p>Your selected menu</p>
              </div>

              <IonButton
                fill="outline"
                size="small"
                className="receipt-refresh"
                onClick={() => setCart(getCart())}
              >
                <IonIcon icon={refreshOutline} slot="start" />
                Refresh
              </IonButton>
            </div>
              {cart.length === 0 ? (
                <div className="order-empty">
                  <IonIcon icon={cartOutline} />
                  <h3>Your cart is empty</h3>
                  <p>
                    Your selected drinks will appear here.
                  </p>

                  <button
                    type="button"
                    onClick={() => navigate('/drink-menu')}
                  >
                    Browse Menu
                  </button>
                </div>
              ) : (
                <>
                  <div className="cart-list">
                    {cart.map((item) => (
                      <article
                        className="cart-item"
                        key={item.menu.id}
                      >
                        <div className="cart-item-info">
                          <h3>{item.menu.nama_menu}</h3>

                          <p>
                            {formatPrice(
                              Number(item.menu.harga_jual),
                            )}
                          </p>

                          <strong>
                            {formatPrice(
                              Number(item.menu.harga_jual) *
                              item.quantity,
                            )}
                          </strong>
                        </div>

                        <div className="cart-item-actions">
                          <IonButton
                            fill="clear"
                            size="small"
                            onClick={() =>
                              handleQuantity(
                                item.menu.id,
                                item.quantity - 1,
                              )
                            }
                          >
                            <IonIcon icon={removeOutline} />
                          </IonButton>

                          <span>{item.quantity}</span>

                          <IonButton
                            fill="clear"
                            size="small"
                            disabled={!item.menu.stok_tersedia}
                            onClick={() =>
                              handleQuantity(
                                item.menu.id,
                                item.quantity + 1,
                              )
                            }
                          >
                            <IonIcon icon={addOutline} />
                          </IonButton>

                          <IonButton
                            fill="clear"
                            color="danger"
                            size="small"
                            onClick={() =>
                              handleRemove(item.menu.id)
                            }
                          >
                            <IonIcon icon={trashOutline} />
                          </IonButton>
                        </div>
                      </article>
                    ))}
                  </div>

                  <div className="cart-summary">
                    <div className="cart-subtotal">
                      <span>Subtotal</span>
                      <strong>{formatPrice(subtotal)}</strong>
                    </div>

                    <IonButton
                      expand="block"
                      disabled={cart.length === 0}
                      onClick={() => navigate('/checkout')}
                    >
                      Continue
                    </IonButton>
                  </div>
                </>
              )}
            </section>
          )}

          {activeTab === 'receipt' && (
            <section className="order-section">
              <div className="receipt-heading">
                <div>
                  <h3>Queue Receipt</h3>
                  <p>Your order history and payment details</p>
                </div>

                <IonButton
                  fill="outline"
                  size="small"
                  className="receipt-refresh"
                  onClick={() => void fetchOrders()}
                  disabled={loadingOrders}
                >
                  <IonIcon icon={refreshOutline} slot="start" />
                  Refresh
                </IonButton>
              </div>

              {loadingOrders ? (
                <div className="order-empty">
                  <IonSpinner name="crescent" />
                  <h3>Loading receipt...</h3>
                  <p>Please wait while we retrieve your orders.</p>
                </div>
              ) : orderError ? (
                <div className="order-empty">
                  <IonIcon icon={documentTextOutline} />
                  <h3>Failed to load receipt</h3>
                  <p>{orderError}</p>

                  <button
                    type="button"
                    onClick={() => void fetchOrders()}
                  >
                    Try Again
                  </button>
                </div>
              ) : orders.length === 0 ? (
                <div className="order-empty">
                  <IonIcon icon={documentTextOutline} />
                  <h3>No receipt yet</h3>
                  <p>
                    Your order receipt and queue status will appear here.
                  </p>
                </div>
              ) : (
                <div className="receipt-list">
                  {orders.map((order) => (
                    <button
                      type="button"
                      className="receipt-card-trigger"
                      key={order.id}
                      onClick={() =>
                        navigate(`/receipt/${order.id}`)
                      }
                    >
                      <div className="receipt-card-main">
                        <div className="receipt-card-code">
                          <span>QUEUE NUMBER / REDEEM CODE</span>
                          <h3>{order.kode_antrean}</h3>
                          <p>
                            {formatOrderDate(order.created_at)}
                          </p>
                        </div>

                        <span className="receipt-status">
                          {order.status}
                        </span>
                      </div>

                      <div className="receipt-card-bottom">
                        <div>
                          <span>Total Pembayaran</span>
                          <strong>
                            {formatPrice(Number(order.total))}
                          </strong>
                        </div>

                        <span className="receipt-expand">
                          Lihat Detail →
                        </span>
                      </div>
                    </button>
                  ))}
                </div>
              )}
            </section>
          )}
        </div>
      </IonContent>

      <IonTabBar slot="bottom" className="home-tabbar">
        <IonTabButton
          tab="home"
          onClick={() => navigate('/home')}
        >
          <IonIcon icon={homeOutline} />
          <IonLabel>Home</IonLabel>
        </IonTabButton>

        <IonTabButton
          tab="menu"
          onClick={() => navigate('/drink-menu')}
        >
          <IonIcon icon={cafeOutline} />
          <IonLabel>Drink Menu</IonLabel>
        </IonTabButton>

        <IonTabButton tab="orders" selected>
          <IonIcon icon={receiptOutline} />
          <IonLabel>Your Order</IonLabel>
        </IonTabButton>
      </IonTabBar>
    </IonPage>
  );
};

export default YourOrder;
