
import {
    IonContent,
    IonPage,
    IonIcon,
    IonTabBar,
    IonTabButton,
    IonLabel,
    IonSearchbar,
    IonSegment,
    IonSegmentButton,
    IonButton,
    } from '@ionic/react';
    import {
    homeOutline,
    cafeOutline,
    receiptOutline,
    addOutline,
    } from 'ionicons/icons';
    import { useState } from 'react';
    import { useNavigate } from 'react-router-dom';
    import './DrinkMenu.css';

    type Category = 'Coffee' | 'Chocolate' | 'Others';

    const menus = [
    {
        id: 1,
        name: 'Iced Americano',
        category: 'Coffee',
        description: 'Double espresso and water, served cold',
        price: 20000,
    },
    {
        id: 2,
        name: 'Iced Coffee Sweet Heaven',
        category: 'Coffee',
        description: 'Double espresso with condensed milk, served cold',
        price: 24000,
    },
    {
        id: 3,
        name: 'Hot Cappucino',
        category: 'Coffee',
        description: 'Double espresso and fresh milk, served hot',
        price: 23000,
    },
    {
        id: 4,
        name: 'Iced Cappucino',
        category: 'Coffee',
        description: 'Double espresso and fresh milk, served cold',
        price: 23500,
    },
    {
        id: 5,
        name: 'Iced Coffee Lemonade',
        category: 'Coffee',
        description: 'Double espresso with fresh lemonade juice, served cold',
        price: 25000,
    },
    {
        id: 6,
        name: 'Iced Mocaccino',
        category: 'Coffee',
        description: 'Double espresso with chocolate paste, served cold',
        price: 24000,
    },
    {
        id: 7,
        name: 'Hot Chocolate',
        category: 'Chocolate',
        description: 'Sweetened dark chocolate, served hot',
        price: 20000,
    },
    {
        id: 8,
        name: 'Iced Chocolate',
        category: 'Chocolate',
        description: 'Sweetened dark chocolate with whipped cream and stick wafer',
        price: 22000,
    },
    {
        id: 9,
        name: 'Iced Lemonade',
        category: 'Others',
        description: 'Fresh lemon juice and soda water, served cold',
        price: 18000,
    },
    {
        id: 10,
        name: 'Iced Strawberry Lemonade',
        category: 'Others',
        description: 'Iced lemonade with fresh strawberry juice, served cold',
        price: 18500,
    },
    {
        id: 11,
        name: 'Iced Yin & Yang',
        category: 'Others',
        description: 'Dark chocolate and evaporated milk, served cold',
        price: 18500,
    },
    {
        id: 12,
        name: 'Iced Orange Lemonade',
        category: 'Others',
        description: 'Iced lemonade with fresh orange juice, served cold',
        price: 18500,
    },
    ];

    const DrinkMenu: React.FC = () => {
    const navigate = useNavigate();
    const [category, setCategory] = useState<Category>('Coffee');
    const [search, setSearch] = useState('');

    const filteredMenus = menus.filter((menu) => {
        return (
        menu.category === category &&
        menu.name.toLowerCase().includes(search.toLowerCase())
        );
    });

    const formatPrice = (price: number) =>
        `Rp ${price.toLocaleString('id-ID')}`;

    return (
        <IonPage>
        <IonContent fullscreen className="drink-content">
            <div className="drink-container">
            <header className="drink-header">
                <h2>
                What would you
                <br />
                like to drink today?
                </h2>

                <button type="button" className="drink-menu-button">
                <span>☰</span>
                </button>
            </header>

            <IonSearchbar
                value={search}
                onIonInput={(event) =>
                setSearch(event.detail.value ?? '')
                }
                placeholder="Search..."
                className="drink-search"
                showClearButton="focus"
            />

            <IonSegment
                value={category}
                onIonChange={(event) =>
                setCategory(event.detail.value as Category)
                }
                className="drink-category"
            >
                <IonSegmentButton value="Coffee">
                <IonLabel>Coffee</IonLabel>
                </IonSegmentButton>

                <IonSegmentButton value="Chocolate">
                <IonLabel>Chocolate</IonLabel>
                </IonSegmentButton>

                <IonSegmentButton value="Others">
                <IonLabel>Others</IonLabel>
                </IonSegmentButton>
            </IonSegment>

            <section className="drink-list">
                {filteredMenus.map((menu) => (
                <article className="drink-card" key={menu.id}>
                    <div className="drink-image">
                    <IonIcon icon={cafeOutline} />
                    </div>

                    <div className="drink-information">
                    <h3>{menu.name}</h3>
                    <p>{menu.description}</p>
                    <strong>{formatPrice(menu.price)}</strong>
                    </div>

                    <IonButton
                    className="drink-add-button"
                    aria-label={`Tambah ${menu.name}`}
                    onClick={() =>
                        console.log(`Menu dipilih: ${menu.name}`)
                    }
                    >
                    <IonIcon icon={addOutline} />
                    </IonButton>
                </article>
                ))}

                {filteredMenus.length === 0 && (
                <div className="drink-empty">
                    Menu tidak ditemukan.
                </div>
                )}
            </section>
            </div>
        </IonContent>

        <IonTabBar slot="bottom" className="drink-tabbar">
            <IonTabButton
            tab="home"
            onClick={() => navigate('/home')}
            >
            <IonIcon icon={homeOutline} />
            <IonLabel>Home</IonLabel>
            </IonTabButton>

            <IonTabButton tab="menu" selected>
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
        </IonPage>
    );
    };

    export default DrinkMenu;
