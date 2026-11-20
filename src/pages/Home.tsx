
import {
  IonContent,
  IonPage,
  IonIcon,
  IonTabBar,
  IonTabButton,
  IonLabel,
  IonPopover,
  IonItem,
  IonList,
  IonAlert,
} from '@ionic/react';
import {
  homeOutline,
  cafeOutline,
  receiptOutline,
  menuOutline,
  createOutline,
  logOutOutline,
} from 'ionicons/icons';
import { useState } from 'react';
import { useNavigate } from 'react-router-dom';

import {
  logoutCustomer,
  changeCustomerPassword,
} from '../services/api';

import './Home.css';

interface Customer {
  id: number;
  phone: string;
  role: string;
  must_change_password: boolean;
}

const Home: React.FC = () => {
  const navigate = useNavigate();

  const [menuOpen, setMenuOpen] = useState(false);
  const [showLogoutAlert, setShowLogoutAlert] = useState(false);
  const [showPasswordAlert, setShowPasswordAlert] = useState(false);
  const [showFeedbackAlert, setShowFeedbackAlert] = useState(false);
  const [feedbackMessage, setFeedbackMessage] = useState('');

  // Mengambil data pelanggan dari localStorage
  const getCustomer = (): Customer | null => {
    try {
      const savedUser = localStorage.getItem('cafe_user');

      if (!savedUser) return null;

      return JSON.parse(savedUser) as Customer;
    } catch {
      return null;
    }
  };

  const customer = getCustomer();

  // Logout pelanggan
  const handleLogout = async () => {
    setShowLogoutAlert(false);

    const token = localStorage.getItem('cafe_token');

    try {
      if (token) {
        await logoutCustomer(token);
      }
    } catch (error) {
      console.error('Logout API:', error);
    } finally {
      localStorage.removeItem('cafe_token');
      localStorage.removeItem('cafe_user');

      navigate('/login', { replace: true });
    }
  };

  // Mengganti password pelanggan
  const handleChangePassword = async (values: any) => {
    const newPassword = values?.newPassword;

    if (!newPassword || newPassword.length < 8) {
      setFeedbackMessage('Password baru minimal 8 karakter.');
      setShowFeedbackAlert(true);
      return;
    }

    const token = localStorage.getItem('cafe_token');

    if (!token) {
      setFeedbackMessage('Sesi login tidak ditemukan. Silakan login kembali.');
      setShowFeedbackAlert(true);
      return;
    }

    try {
      await changeCustomerPassword(newPassword, token);

      setFeedbackMessage('Password berhasil diubah.');
      setShowFeedbackAlert(true);
    } catch (error) {
      setFeedbackMessage(
        error instanceof Error
          ? error.message
          : 'Gagal mengganti password.',
      );
      setShowFeedbackAlert(true);
    }
  };

  return (
    <IonPage>
      <IonContent fullscreen className="home-content">
        <div className="profile-container">

          {/* Header dan menu */}
          <header className="profile-header">
            <div className="header-actions">
              <button
                type="button"
                aria-label="Menu"
                id="account-menu-trigger"
                onClick={() => setMenuOpen(true)}
              >
                <IonIcon icon={menuOutline} />
              </button>
            </div>
          </header>

          {/* Pilihan menu */}
          <IonPopover
            trigger="account-menu-trigger"
            isOpen={menuOpen}
            onDidDismiss={() => setMenuOpen(false)}
          >
            <IonList>
              <IonItem
                button
                onClick={() => {
                  setMenuOpen(false);
                  setShowLogoutAlert(true);
                }}
              >
                <IonIcon icon={logOutOutline} slot="start" />
                Logout
              </IonItem>
            </IonList>
          </IonPopover>

          <h2 className="account-title">My Account</h2>

          {/* Informasi akun pelanggan */}
          <section className="profile-fields">

            <div className="profile-field">
              <label>Nomor HP</label>

              <div className="profile-value">
                <span>
                  {customer?.phone || 'Nomor HP tidak tersedia'}
                </span>
              </div>
            </div>

            <div className="profile-field">
              <label>Password</label>

              <div className="profile-value">
                <span>••••••••</span>

                <button
                  type="button"
                  aria-label="Edit password"
                  onClick={() => setShowPasswordAlert(true)}
                >
                  <IonIcon icon={createOutline} />
                </button>
              </div>
            </div>

          </section>
        </div>
      </IonContent>

      {/* Navigasi bawah */}
      <IonTabBar slot="bottom" className="home-tabbar">
        <IonTabButton tab="home" selected>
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

        <IonTabButton
          tab="orders"
          onClick={() => navigate('/your-order')}
        >
          <IonIcon icon={receiptOutline} />
          <IonLabel>Your Order</IonLabel>
        </IonTabButton>
      </IonTabBar>

      {/* Konfirmasi logout */}
      <IonAlert
        isOpen={showLogoutAlert}
        header="Logout"
        message="Apakah kamu yakin ingin keluar dari akun?"
        buttons={[
          {
            text: 'Batal',
            role: 'cancel',
          },
          {
            text: 'Logout',
            role: 'confirm',
            handler: handleLogout,
          },
        ]}
        onDidDismiss={() => setShowLogoutAlert(false)}
      />

      {/* Form ganti password */}
      <IonAlert
        isOpen={showPasswordAlert}
        header="Ubah Password"
        message="Masukkan password baru. Minimal 8 karakter."
        inputs={[
          {
            name: 'newPassword',
            type: 'password',
            placeholder: 'Password baru',
            attributes: {
              minlength: 8,
            },
          },
        ]}
        buttons={[
          {
            text: 'Batal',
            role: 'cancel',
          },
          {
            text: 'Simpan',
            role: 'confirm',
            handler: handleChangePassword,
          },
        ]}
        onDidDismiss={() => setShowPasswordAlert(false)}
      />

      {/* Pesan hasil */}
      <IonAlert
        isOpen={showFeedbackAlert}
        header="Informasi"
        message={feedbackMessage}
        buttons={['OK']}
        onDidDismiss={() => setShowFeedbackAlert(false)}
      />

    </IonPage>
  );
};

export default Home;
