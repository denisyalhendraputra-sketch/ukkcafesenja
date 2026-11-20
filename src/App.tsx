
import {
  IonApp,
  IonRouterOutlet,
  setupIonicReact,
} from '@ionic/react';
import { IonReactRouter } from '@ionic/react-router';
import type { ReactElement, ReactNode } from 'react';
import { Navigate, Route } from 'react-router-dom';

import ChangePassword from './pages/ChangePassword';
import Checkout from './pages/Checkout';
import DrinkMenu from './pages/DrinkMenu';
import Home from './pages/Home';
import Login from './pages/Login';
import ReceiptDetail from './pages/ReceiptDetail';
import YourOrder from './pages/YourOrder';
import {
  isAuthenticated,
  mustChangePassword,
} from './services/auth';

import '@ionic/react/css/core.css';
import '@ionic/react/css/normalize.css';
import '@ionic/react/css/structure.css';
import '@ionic/react/css/typography.css';
import '@ionic/react/css/padding.css';
import '@ionic/react/css/float-elements.css';
import '@ionic/react/css/text-alignment.css';
import '@ionic/react/css/text-transformation.css';
import '@ionic/react/css/flex-utils.css';
import '@ionic/react/css/display.css';

import './theme/variables.css';

setupIonicReact();

const ProtectedRoute = ({
  children,
}: {
  children: ReactNode;
}): ReactElement => {
  if (!isAuthenticated()) {
    return <Navigate to="/login" replace />;
  }

  if (mustChangePassword()) {
    return <Navigate to="/change-password" replace />;
  }

  return <>{children}</>;
};

const PasswordRoute = ({
  children,
}: {
  children: ReactNode;
}): ReactElement => {
  if (!isAuthenticated()) {
    return <Navigate to="/login" replace />;
  }

  if (!mustChangePassword()) {
    return <Navigate to="/home" replace />;
  }

  return <>{children}</>;
};

const App = (): ReactElement => (
  <IonApp>
    <IonReactRouter>
      <IonRouterOutlet>
        <Route path="/login" element={<Login />} />

        <Route
          path="/change-password"
          element={
            <PasswordRoute>
              <ChangePassword />
            </PasswordRoute>
          }
        />

        <Route
          path="/home"
          element={
            <ProtectedRoute>
              <Home />
            </ProtectedRoute>
          }
        />

        <Route
          path="/drink-menu"
          element={
            <ProtectedRoute>
              <DrinkMenu />
            </ProtectedRoute>
          }
        />

        <Route
          path="/your-order"
          element={
            <ProtectedRoute>
              <YourOrder />
            </ProtectedRoute>
          }
        />

        <Route
          path="/receipt/:orderId"
          element={
            <ProtectedRoute>
              <ReceiptDetail />
            </ProtectedRoute>
          }
        />

        <Route
          path="/checkout"
          element={
            <ProtectedRoute>
              <Checkout />
            </ProtectedRoute>
          }
        />

        <Route
          path="/"
          element={<Navigate to="/login" replace />}
        />
      </IonRouterOutlet>
    </IonReactRouter>
  </IonApp>
);

export default App;
