
import {
  IonButton,
  IonContent,
  IonInput,
  IonPage,
  IonSegment,
  IonSegmentButton,
  IonLabel,
  IonLoading,
  IonAlert,
} from '@ionic/react';
import { useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { loginCustomer, registerCustomer } from '../services/api';
import './Login.css';

const Login: React.FC = () => {
  const navigate = useNavigate();

  const [mode, setMode] = useState<'login' | 'signup'>('login');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState('');
  const [showForgotAlert, setShowForgotAlert] = useState(false);

  const handleLogin = async () => {
    if (!phone.trim() || !password) {
      setMessage('Nomor HP dan password wajib diisi.');
      return;
    }

    try {
      setLoading(true);
      setMessage('');

      const result = await loginCustomer(phone.trim(), password);

      localStorage.setItem('cafe_token', result.token);
      localStorage.setItem('cafe_user', JSON.stringify(result.user));

      if (result.must_change_password) {
        navigate('/change-password', { replace: true });
      } else {
        navigate('/home', { replace: true });
      }
    } catch (error) {
      setMessage(
        error instanceof Error
          ? error.message
          : 'Terjadi kesalahan saat login.',
      );
    } finally {
      setLoading(false);
    }
  };

  const handleSignup = async () => {
    const cleanPhone = phone.trim();

    if (!cleanPhone || !password || !confirmPassword) {
      setMessage('Semua kolom wajib diisi.');
      return;
    }

    if (!/^[0-9]{10,}$/.test(cleanPhone)) {
      setMessage('Nomor HP harus berupa angka dan minimal 10 digit.');
      return;
    }

    if (password.length < 8) {
      setMessage('Password minimal 8 karakter.');
      return;
    }

    if (password !== confirmPassword) {
      setMessage('Konfirmasi password tidak sesuai.');
      return;
    }

    try {
      setLoading(true);
      setMessage('');

      const result = await registerCustomer(
        cleanPhone,
        password,
        confirmPassword,
      );

      setMode('login');
      setPassword('');
      setConfirmPassword('');
      setMessage(result.message);
    } catch (error) {
      setMessage(
        error instanceof Error
          ? error.message
          : 'Terjadi kesalahan saat pendaftaran.',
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
            <p>A way to enjoy bitter and sweet of life</p>
          </header>

          <main className="auth-card">
            <IonSegment
              value={mode}
              onIonChange={(event) => {
                const selectedMode = event.detail.value;

                if (
                  selectedMode === 'login' ||
                  selectedMode === 'signup'
                ) {
                  setMode(selectedMode);
                  setMessage('');
                  setPassword('');
                  setConfirmPassword('');
                }
              }}
              className="auth-segment"
            >
              <IonSegmentButton value="login">
                <IonLabel>Login</IonLabel>
              </IonSegmentButton>

              <IonSegmentButton value="signup">
                <IonLabel>Sign Up</IonLabel>
              </IonSegmentButton>
            </IonSegment>

            <div className="auth-form">
              <IonInput
                label="Nomor HP"
                labelPlacement="stacked"
                type="tel"
                inputmode="numeric"
                value={phone}
                onIonInput={(event) =>
                  setPhone(event.detail.value ?? '')
                }
                className="auth-input"
              />

              <IonInput
                label="Password"
                labelPlacement="stacked"
                type="password"
                value={password}
                onIonInput={(event) =>
                  setPassword(event.detail.value ?? '')
                }
                className="auth-input"
              />

              {mode === 'signup' && (
                <IonInput
                  label="Confirm Password"
                  labelPlacement="stacked"
                  type="password"
                  value={confirmPassword}
                  onIonInput={(event) =>
                    setConfirmPassword(event.detail.value ?? '')
                  }
                  className="auth-input"
                />
              )}

              {mode === 'login' && (
                <button
                  className="forgot-password"
                  type="button"
                  onClick={() => setShowForgotAlert(true)}
                >
                  Forgot password?
                </button>
              )}

              {message && (
                <p
                  role="alert"
                  style={{
                    color: message.toLowerCase().includes('berhasil')
                      ? '#34734b'
                      : '#a33b2b',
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
                onClick={mode === 'login' ? handleLogin : handleSignup}
                disabled={loading}
              >
                {mode === 'login' ? 'Login' : 'Sign Up'}
              </IonButton>
            </div>
          </main>
        </div>
      </IonContent>

      <IonAlert
        isOpen={showForgotAlert}
        onDidDismiss={() => setShowForgotAlert(false)}
        header="Lupa Password?"
        message="Silakan datang ke kasir Kedai Kopi Senja untuk meminta password sementara. Setelah mendapatkan password, gunakan password tersebut untuk login. Kamu akan diarahkan ke halaman penggantian password."
        buttons={['Mengerti']}
      />

      <IonLoading
        isOpen={loading}
        message={mode === 'login' ? 'Sedang login...' : 'Mendaftarkan akun...'}
      />
    </IonPage>
  );
};

export default Login;
