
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
import './Home.css';


const Home: React.FC = () => {
  const navigate = useNavigate();
  const [menuOpen, setMenuOpen] = useState(false);
  const [showLogoutAlert, setShowLogoutAlert] = useState(false);

  const handleLogout = () => {
    setShowLogoutAlert(false);
    navigate('/login', { replace: true });
  };

  return (
    <IonPage>
      <IonContent fullscreen className="home-content">
        <div className="profile-container">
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

          <section className="profile-fields">
            <div className="profile-field">
              <label>Nomor HP</label>
              <div className="profile-value">
                <span>Nomor HP pelanggan</span>
              </div>
            </div>

            <div className="profile-field">
              <label>Password</label>
              <div className="profile-value">
                <span>••••••••</span>
                <button type="button" aria-label="Edit password">
                  <IonIcon icon={createOutline} />
                </button>
              </div>
            </div>
          </section>
        </div>
      </IonContent>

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

        <IonTabButton tab="orders">
          <IonIcon icon={receiptOutline} />
          <IonLabel>Your Order</IonLabel>
        </IonTabButton>
      </IonTabBar>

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
    </IonPage>
  );
};

export default Home;
