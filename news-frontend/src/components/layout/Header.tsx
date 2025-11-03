import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import './Header.css';

export function Header() {
  const { isAuthenticated, user, logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    navigate('/');
  };

  return (
    <header className="header">
      <div className="container">
        <div className="header-content">
          <Link to="/" className="logo">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M4 6H20V18H4V6Z" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
              <path d="M8 10H16M8 14H14" stroke="currentColor" strokeWidth="2" strokeLinecap="round"/>
            </svg>
            <span>AllNews</span>
          </Link>

          <nav className="nav">
            <Link to="/articles" className="nav-link">Articles</Link>
            {isAuthenticated && (
              <>
                <Link to="/feed" className="nav-link">My Feed</Link>
                <Link to="/saved" className="nav-link">Saved</Link>
                <Link to="/preferences" className="nav-link">Preferences</Link>
              </>
            )}
          </nav>

          <div className="header-actions">
            {isAuthenticated ? (
              <>
                <span className="user-name">Hi, {user?.name}</span>
                <button onClick={handleLogout} className="btn btn-outline">Log out</button>
              </>
            ) : (
              <>
                <Link to="/login" className="btn btn-link">Log in</Link>
                <Link to="/register" className="btn btn-primary">Sign up</Link>
              </>
            )}
          </div>
        </div>
      </div>
    </header>
  );
}

