
import {
  IonButton,
  IonContent,
  IonInput,
  IonPage,
  IonLoading,
} from '@ionic/react';
import { useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { changeCustomerPassword } from '../services/api';
import './Login.css';

const ChangePassword: React.FC = () => {
  const navigate = useNavigate();

  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState('');

  const handleChangePassword = async () => {
    const token = localStorage.getItem('cafe_token');

    if (!token) {
      setMessage('Sesi login tidak ditemukan. Silakan login kembali.');
      return;
    }

    if (!newPassword || !confirmPassword) {
      setMessage('Semua kolom wajib diisi.');
      return;
    }

    if (newPassword.length < 8) {
      setMessage('Password baru minimal 8 karakter.');
      return;
    }

    if (newPassword !== confirmPassword) {
      setMessage('Konfirmasi password tidak sesuai.');
      return;
    }

    try {
      setLoading(true);
      setMessage('');

      await changeCustomerPassword(newPassword, token);

      const savedUser = localStorage.getItem('cafe_user');

      if (savedUser) {
        const user = JSON.parse(savedUser);
        user.must_change_password = false;
        localStorage.setItem('cafe_user', JSON.stringify(user));
      }

      navigate('/home', { replace: true });
    } catch (error) {
      setMessage(
        error instanceof Error
          ? error.message
          : 'Gagal mengganti password.',
      );
    } finally {
      setLoading(false);
    }
  };

  return (
    <IonPage>
      <IonContent fullscreen className="auth-content">
        <div className="auth-background">
          <header className="brand">
            <h1>cafe senja</h1>
            <p>Silakan buat password baru untuk akunmu</p>
          </header>

          <main className="auth-card">
            <h2>Change Password</h2>

            <div className="auth-form">
              <IonInput
                label="Password Baru"
                labelPlacement="stacked"
                type="password"
                value={newPassword}
                onIonInput={(event) =>
                  setNewPassword(event.detail.value ?? '')
                }
                className="auth-input"
              />

              <IonInput
                label="Konfirmasi Password Baru"
                labelPlacement="stacked"
                type="password"
                value={confirmPassword}
                onIonInput={(event) =>
                  setConfirmPassword(event.detail.value ?? '')
                }
                className="auth-input"
              />

              {message && (
                <p
                  role="alert"
                  style={{
                    color: '#a33b2b',
                    fontSize: '13px',
                    lineHeight: 1.5,
                  }}
                >
                  {message}
                </p>
              )}

              <IonButton
                expand="block"
                className="auth-submit"
                onClick={handleChangePassword}
                disabled={loading}
              >
                Simpan Password Baru
              </IonButton>
            </div>
          </main>
        </div>
      </IonContent>

      <IonLoading
        isOpen={loading}
        message="Menyimpan password..."
      />
    </IonPage>
  );
};

export default ChangePassword;
