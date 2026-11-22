
import {
  IonContent,
  IonPage,
  IonIcon,
  IonButton,
  IonSpinner,
} from '@ionic/react';
import {
  arrowBackOutline,
  copyOutline,
  receiptOutline,
} from 'ionicons/icons';
import { useCallback, useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';

import {
  getCustomerOrders,
  type CustomerOrder,
} from '../services/api';
import { getAuthToken } from '../services/auth';

import './ReceiptDetail.css';

const ReceiptDetail: React.FC = () => {
  const navigate = useNavigate();
  const { orderId } = useParams<{ orderId: string }>();

  const [order, setOrder] = useState<CustomerOrder | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [copied, setCopied] = useState(false);

  const formatPrice = (price: number) =>
    `Rp ${Number(price || 0).toLocaleString('id-ID')}`;

  const formatDate = (date: string) => {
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

  const fetchOrder = useCallback(async () => {
    const token = getAuthToken();

    if (!token) {
      setError('Sesi login tidak ditemukan. Silakan login kembali.');
      setLoading(false);
      return;
    }

    try {
      const data = await getCustomerOrders(token);

      const selectedOrder = data.find(
        (item) => String(item.id) === orderId,
      );

      if (!selectedOrder) {
        setError('Pesanan tidak ditemukan.');
        setOrder(null);
        return;
      }

      setOrder(selectedOrder);
      setError('');
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : 'Gagal mengambil detail pesanan.',
      );
    } finally {
      setLoading(false);
    }
  }, [orderId]);

  useEffect(() => {
    const loadOrder = async () => {
      await Promise.resolve();
      await fetchOrder();
    };

    void loadOrder();
  }, [fetchOrder]);

  const handleCopyCode = async () => {
    if (!order) return;

    try {
      await navigator.clipboard.writeText(order.kode_antrean);
      setCopied(true);
    } catch {
      setError('Gagal menyalin kode redeem.');
    }
  };

  return (
    <IonPage>
      <IonContent fullscreen className="receipt-detail-content">
        <div className="receipt-detail-container">
          <header className="receipt-detail-header">
            <IonButton
              fill="clear"
              className="receipt-back-button"
              onClick={() => navigate('/your-order')}
            >
              <IonIcon icon={arrowBackOutline} slot="start" />
              Kembali
            </IonButton>

            <h2>Detail Struk</h2>
            <p>Rincian pesanan Kedai Kopi Senja</p>
          </header>

          {loading ? (
            <div className="receipt-detail-message">
              <IonSpinner name="crescent" />
              <p>Memuat detail pesanan...</p>
            </div>
          ) : error ? (
            <div className="receipt-detail-message">
              <IonIcon icon={receiptOutline} />
              <h3>Pesanan tidak tersedia</h3>
              <p>{error}</p>

              <IonButton
                onClick={() => {
                  setLoading(true);
                  void fetchOrder();
                }}
                className="receipt-action-button"
              >
                Coba Lagi
              </IonButton>
            </div>
          ) : order ? (
            <article className="full-receipt">
              <div className="full-receipt-brand">
                <IonIcon icon={receiptOutline} />
                <h3>KEDAI KOPI SENJA</h3>
                <p>BUKTI PEMESANAN</p>
              </div>

              <div className="redeem-box">
                <span>KODE REDEEM / NOMOR ANTREAN</span>

                <h1>{order.kode_antrean}</h1>

                <p>
                  Tunjukkan kode ini kepada kasir untuk mengambil pesanan.
                </p>

                <IonButton
                  expand="block"
                  className="receipt-action-button"
                  onClick={() => void handleCopyCode()}
                >
                  <IonIcon icon={copyOutline} slot="start" />
                  {copied ? 'Kode Berhasil Disalin' : 'Salin Kode Redeem'}
                </IonButton>
              </div>

              <div className="full-receipt-status">
                <span>Status Pesanan</span>
                <strong>{order.status}</strong>
              </div>

              <div className="full-receipt-section">
                <h4>Informasi Pesanan</h4>

                <div className="full-receipt-row">
                  <span>Tanggal Pemesanan</span>
                  <strong>{formatDate(order.created_at)}</strong>
                </div>

                <div className="full-receipt-row">
                  <span>Jenis Pesanan</span>
                  <strong>
                    {order.nomor_meja
                      ? `Dine In - Meja ${order.nomor_meja}`
                      : 'Takeaway'}
                  </strong>
                </div>

                <div className="full-receipt-row">
                  <span>Metode Pembayaran</span>
                  <strong>{order.metode_pembayaran}</strong>
                </div>

                <div className="full-receipt-row">
                  <span>Status Pembayaran</span>
                  <strong>{order.status_pembayaran}</strong>
                </div>
              </div>

              <div className="full-receipt-section">
                <h4>Detail Menu</h4>

                {order.detail_pesanan?.map((detail) => (
                  <div
                    className="full-receipt-item"
                    key={detail.id}
                  >
                    <div>
                      <strong>{detail.nama_menu}</strong>
                      <span>
                        {detail.jumlah} x{' '}
                        {formatPrice(Number(detail.harga_satuan))}
                      </span>
                    </div>

                    <strong>
                      {formatPrice(Number(detail.subtotal))}
                    </strong>
                  </div>
                ))}
              </div>

              <div className="full-receipt-section">
                <h4>Rincian Pembayaran</h4>

                <div className="full-receipt-row">
                  <span>Subtotal</span>
                  <strong>
                    {formatPrice(Number(order.subtotal))}
                  </strong>
                </div>

                <div className="full-receipt-row">
                  <span>Service Fee (5%)</span>
                  <strong>
                    {formatPrice(Number(order.biaya_layanan))}
                  </strong>
                </div>

                <div className="full-receipt-row">
                  <span>Tax (10%)</span>
                  <strong>
                    {formatPrice(Number(order.pajak))}
                  </strong>
                </div>

                <div className="full-receipt-total">
                  <strong>Total Pembayaran</strong>
                  <strong>
                    {formatPrice(Number(order.total))}
                  </strong>
                </div>
              </div>

              <div className="full-receipt-footer">
                Terima kasih telah memesan di Kedai Kopi Senja.
                <br />
                Silakan tunjukkan kode redeem kepada kasir.
              </div>
            </article>
          ) : null}
        </div>
      </IonContent>
    </IonPage>
  );
};

export default ReceiptDetail;
