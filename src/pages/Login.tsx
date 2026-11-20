
import {
  IonButton,
  IonContent,
  IonInput,
  IonPage,
  IonSegment,
  IonSegmentButton,
  IonLabel,
} from '@ionic/react';
import { useState } from 'react';
import './Login.css';

const Login: React.FC = () => {
  const [mode, setMode] = useState<'login' | 'signup'>('login');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');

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
              onIonChange={(event) =>
                setMode(event.detail.value as 'login' | 'signup')
              }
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
                <button className="forgot-password" type="button">
                  Forgot password?
                </button>
              )}

              <IonButton expand="block" className="auth-submit">
                {mode === 'login' ? 'Login' : 'Sign Up'}
              </IonButton>
            </div>
          </main>
        </div>
      </IonContent>
    </IonPage>
  );
};

export default Login;
