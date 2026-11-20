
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
  IonSpinner,
} from '@ionic/react';
import {
  homeOutline,
  cafeOutline,
  receiptOutline,
  add,
} from 'ionicons/icons';
import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { getMenus } from '../services/api';
import type { Menu } from '../services/api';
import { addToCart } from '../services/cart';

import './DrinkMenu.css';

type Category = 'Minuman' | 'Makanan';

const DrinkMenu: React.FC = () => {
  const navigate = useNavigate();

  const [category, setCategory] = useState<Category>('Minuman');
  const [search, setSearch] = useState('');
  const [menus, setMenus] = useState<Menu[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  // Mengambil data menu dari Laravel API
  useEffect(() => {
    const fetchMenus = async () => {
      try {
        setLoading(true);
        setError('');

        const token = localStorage.getItem('cafe_token');

        if (!token) {
          throw new Error(
            'Sesi login tidak ditemukan. Silakan login kembali.',
          );
        }

        const data = await getMenus(token);
        setMenus(data);
      } catch (err) {
        setError(
          err instanceof Error
            ? err.message
            : 'Terjadi kesalahan saat mengambil menu.',
        );
      } finally {
        setLoading(false);
      }
    };

    fetchMenus();
  }, []);

  // Filter berdasarkan kategori dan pencarian
  const filteredMenus = menus.filter((menu) => {
    const menuCategory =
      (menu.kategori_nama || '').trim().toLowerCase();

    const selectedCategory = category.toLowerCase();
    const searchText = search.trim().toLowerCase();

    return (
      menuCategory === selectedCategory &&
      (
        menu.nama_menu.toLowerCase().includes(searchText) ||
        (menu.deskripsi || '').toLowerCase().includes(searchText)
      )
    );
  });

  // Format harga Rupiah
  const formatPrice = (price: number) => {
    return `Rp ${price.toLocaleString('id-ID')}`;
  };

  // Menambahkan menu ke keranjang
  const handleAddToCart = (menu: Menu) => {
    if (!menu.stok_tersedia) return;

    addToCart(menu);
  };

  return (
    <IonPage>
      <IonContent fullscreen className="drink-content">
        <div className="drink-container">

          {/* Header */}
          <header className="drink-header">
            <h2>
              What would you
              <br />
              like to drink today?
            </h2>
          </header>

          {/* Search */}
          <IonSearchbar
            value={search}
            onIonInput={(event) =>
              setSearch(event.detail.value ?? '')
            }
            placeholder="Search..."
            className="drink-search"
            showClearButton="focus"
          />

          {/* Kategori */}
          <IonSegment
            value={category}
            onIonChange={(event) => {
              const value = event.detail.value;

              if (value === 'Minuman' || value === 'Makanan') {
                setCategory(value);
              }
            }}
            className="drink-category"
          >
            <IonSegmentButton value="Minuman">
              <IonLabel>Minuman</IonLabel>
            </IonSegmentButton>

            <IonSegmentButton value="Makanan">
              <IonLabel>Makanan</IonLabel>
            </IonSegmentButton>
          </IonSegment>

          {/* Daftar menu */}
          <section className="drink-list">

            {loading && (
              <div className="drink-empty">
                <IonSpinner name="crescent" />
                <p>Memuat menu...</p>
              </div>
            )}

            {!loading && error && (
              <div className="drink-empty">
                <p>{error}</p>

                <IonButton
                  onClick={() => window.location.reload()}
                >
                  Coba Lagi
                </IonButton>
              </div>
            )}

            {!loading && !error && filteredMenus.map((menu) => (
              <article className="drink-card" key={menu.id}>
                <div className="drink-image">
                  <IonIcon icon={cafeOutline} />
                </div>

                <div className="drink-information">
                  <h3>{menu.nama_menu}</h3>

                  <p>
                    {menu.deskripsi ||
                      'Tidak ada deskripsi menu.'}
                  </p>

                  <strong>
                    {formatPrice(Number(menu.harga_jual))}
                  </strong>

                  {!menu.stok_tersedia && (
                    <p className="drink-stock-empty">
                      Habis
                    </p>
                  )}
                </div>

                <IonButton
                  className="drink-add-button"
                  aria-label={`Tambah ${menu.nama_menu}`}
                  disabled={!menu.stok_tersedia}
                  onClick={() => handleAddToCart(menu)}
                >
                  <IonIcon icon={add} />
                </IonButton>
              </article>
            ))}

            {!loading &&
              !error &&
              filteredMenus.length === 0 && (
                <div className="drink-empty">
                  Menu tidak ditemukan.
                </div>
              )}

          </section>
        </div>
      </IonContent>

      {/* Navigasi bawah */}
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
