
import {
  IonButton,
  IonContent,
  IonIcon,
  IonItem,
  IonLabel,
  IonPage,
  IonSelect,
  IonSelectOption,
  IonSpinner,
  IonText,
} from '@ionic/react';
import {
  arrowBackOutline,
  checkmarkCircleOutline,
} from 'ionicons/icons';
import { useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { checkoutCustomer } from '../services/api';
import { clearCart, getCart } from '../services/cart';
import type { CartItem } from '../services/cart';

import './Checkout.css';

const Checkout: React.FC = () => {
  const navigate = useNavigate();

  const [cart] = useState<CartItem[]>(() => getCart());
  const [pilihanMeja, setPilihanMeja] = useState<string>('');
  const [metodePembayaran, setMetodePembayaran] =
    useState<'Tunai' | 'QRIS'>('Tunai');

  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const [hasilPesanan, setHasilPesanan] = useState<{
    kode_antrean: string;
    total: number;
    metode_pembayaran: string;
  } | null>(null);

  const subtotal = cart.reduce(
    (total, item) =>
      total + Number(item.menu.harga_jual) * item.quantity,
    0,
  );

  const biayaLayanan = Math.round(subtotal * 0.05);
  const pajak = Math.round((subtotal + biayaLayanan) * 0.1);
  const total = subtotal + biayaLayanan + pajak;

  const formatPrice = (price: number) =>
    `Rp ${price.toLocaleString('id-ID')}`;

  const handleBayar = async () => {
    setError('');

    if (!pilihanMeja) {
      setError('Silakan pilih nomor meja atau Takeaway.');
      return;
    }

    if (cart.length === 0) {
      setError('Keranjang pesanan masih kosong.');
      return;
    }

    const token = localStorage.getItem('cafe_token');

    if (!token) {
      setError('Sesi login tidak ditemukan. Silakan login kembali.');
      return;
    }

    setLoading(true);

    try {
      const nomorMeja: number | null =
        pilihanMeja === 'takeaway'
          ? null
          : Number(pilihanMeja);

      const items = cart.map((item) => ({
        menu_id: item.menu.id,
        jumlah: item.quantity,
      }));

      const response = await checkoutCustomer(
        nomorMeja,
        metodePembayaran,
        items,
        token,
      );

      setHasilPesanan({
        kode_antrean: response.data.kode_antrean,
        total: Number(response.data.total),
        metode_pembayaran: response.data.metode_pembayaran,
      });

      clearCart();
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : 'Checkout gagal. Silakan coba lagi.',
      );
    } finally {
      setLoading(false);
    }
  };

  if (hasilPesanan) {
    return (
      <IonPage>
        <IonContent fullscreen className="checkout-content">
          <div className="checkout-container checkout-success">
            <IonIcon
              icon={checkmarkCircleOutline}
              className="checkout-success-icon"
            />

            <h2>Pesanan Berhasil Disimpan!</h2>

            <p>
              Tunjukkan kode antrean berikut kepada kasir untuk
              melakukan pembayaran.
            </p>

            <div className="checkout-code">
              <span>KODE ANTREAN</span>
              <strong>{hasilPesanan.kode_antrean}</strong>
            </div>

            <div className="checkout-success-total">
              <span>Total Pesanan</span>
              <strong>{formatPrice(hasilPesanan.total)}</strong>
            </div>

            <p>
              Metode pembayaran: {hasilPesanan.metode_pembayaran}
            </p>

            <p className="checkout-unpaid">
              Status pembayaran: Belum Dibayar
            </p>

            <IonButton
              expand="block"
              onClick={() =>
                navigate('/your-order', { replace: true })
              }
            >
              Lihat Queue Receipt
            </IonButton>
          </div>
        </IonContent>
      </IonPage>
    );
  }

  return (
    <IonPage>
      <IonContent fullscreen className="checkout-content">
        <div className="checkout-container">
          <button
            type="button"
            className="checkout-back"
            onClick={() => navigate('/your-order')}
          >
            <IonIcon icon={arrowBackOutline} />
            Kembali ke Keranjang
          </button>

          <header className="checkout-header">
            <h2>Checkout</h2>
            <p>Periksa pesanan sebelum dikirim ke kasir.</p>
          </header>

          <section className="checkout-card">
            <h3>Pilih Meja</h3>

            <IonItem className="checkout-select-item">
              <IonLabel>Meja / Jenis Pesanan</IonLabel>

              <IonSelect
                value={pilihanMeja}
                placeholder="Pilih meja"
                interface="popover"
                onIonChange={(event) =>
                  setPilihanMeja(event.detail.value)
                }
              >
                {Array.from({ length: 10 }, (_, index) => (
                  <IonSelectOption
                    key={index + 1}
                    value={String(index + 1)}
                  >
                    Meja {index + 1}
                  </IonSelectOption>
                ))}

                <IonSelectOption value="takeaway">
                  Dibawa Pulang (Takeaway)
                </IonSelectOption>
              </IonSelect>
            </IonItem>
          </section>

          <section className="checkout-card">
            <h3>Rincian Pesanan</h3>

            {cart.length === 0 ? (
              <p>Keranjang masih kosong.</p>
            ) : (
              cart.map((item) => (
                <div
                  className="checkout-menu-row"
                  key={item.menu.id}
                >
                  <div>
                    <strong>{item.menu.nama_menu}</strong>
                    <span>
                      {item.quantity} ×{' '}
                      {formatPrice(Number(item.menu.harga_jual))}
                    </span>
                  </div>

                  <strong>
                    {formatPrice(
                      Number(item.menu.harga_jual) * item.quantity,
                    )}
                  </strong>
                </div>
              ))
            )}

            <div className="checkout-divider" />

            <div className="checkout-price-row">
              <span>Subtotal</span>
              <strong>{formatPrice(subtotal)}</strong>
            </div>

            <div className="checkout-price-row">
              <span>Service (5%)</span>
              <strong>{formatPrice(biayaLayanan)}</strong>
            </div>

            <div className="checkout-price-row">
              <span>Pajak (10%)</span>
              <strong>{formatPrice(pajak)}</strong>
            </div>

            <div className="checkout-divider" />

            <div className="checkout-price-row checkout-total">
              <strong>TOTAL</strong>
              <strong>{formatPrice(total)}</strong>
            </div>
          </section>

          <section className="checkout-card">
            <h3>Metode Pembayaran</h3>

            <div className="checkout-payment-options">
              <button
                type="button"
                className={
                  metodePembayaran === 'Tunai'
                    ? 'checkout-payment active'
                    : 'checkout-payment'
                }
                onClick={() => setMetodePembayaran('Tunai')}
              >
                Tunai
              </button>

              <button
                type="button"
                className={
                  metodePembayaran === 'QRIS'
                    ? 'checkout-payment active'
                    : 'checkout-payment'
                }
                onClick={() => setMetodePembayaran('QRIS')}
              >
                QRIS
              </button>
            </div>

            <p className="checkout-payment-note">
              Pembayaran dilakukan melalui kasir. Tunjukkan kode
              antrean setelah pesanan berhasil disimpan.
            </p>
          </section>

          {error && (
            <IonText color="danger">
              <p className="checkout-error">{error}</p>
            </IonText>
          )}

          <IonButton
            expand="block"
            className="checkout-submit"
            disabled={loading || cart.length === 0}
            onClick={handleBayar}
          >
            {loading ? (
              <>
                <IonSpinner name="crescent" />
                <span>Memproses...</span>
              </>
            ) : (
              'Bayar'
            )}
          </IonButton>
        </div>
      </IonContent>
    </IonPage>
  );
};

export default Checkout;
