
import {
    IonContent,
    IonPage,
    IonIcon,
    IonTabBar,
    IonTabButton,
    IonLabel,
    IonSegment,
    IonSegmentButton,
    } from '@ionic/react';
    import {
    homeOutline,
    cafeOutline,
    receiptOutline,
    cartOutline,
    documentTextOutline,
    } from 'ionicons/icons';
    import { useState } from 'react';
    import { useNavigate } from 'react-router-dom';

    import './YourOrder.css';

    const YourOrder: React.FC = () => {
    const navigate = useNavigate();
    const [activeTab, setActiveTab] = useState('cart');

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
                setActiveTab(event.detail.value as string)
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
                </section>
            )}

            {activeTab === 'receipt' && (
                <section className="order-section">
                <div className="order-empty">
                    <IonIcon icon={documentTextOutline} />
                    <h3>No receipt yet</h3>
                    <p>
                    Your order receipt and queue status will appear here.
                    </p>
                </div>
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
