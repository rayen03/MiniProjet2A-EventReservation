import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';

export function Navbar() {
  const { isAuthenticated, isAdmin, logout, user } = useAuth();
  const navigate = useNavigate();

  const handleLogout = () => {
    logout();
    navigate('/app/');
  };

  return (
    <nav className="border-b border-border bg-surface/80 backdrop-blur-sm sticky top-0 z-50">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex justify-between h-16 items-center">
          <Link to="/app/" className="flex items-center gap-2">
            <span className="font-display text-2xl text-accent">EventHub</span>
          </Link>

          <div className="flex items-center gap-6">
            <Link
              to="/app/events"
              className="text-text-muted hover:text-text transition-colors"
            >
              Events
            </Link>

            {isAuthenticated ? (
              <>
                <Link
                  to="/app/dashboard"
                  className="text-text-muted hover:text-text transition-colors"
                >
                  My Reservations
                </Link>
                {isAdmin && (
                  <Link
                    to="/app/admin"
                    className="text-text-muted hover:text-text transition-colors"
                  >
                    Admin
                  </Link>
                )}
                <div className="flex items-center gap-4">
                  <span className="text-text-muted text-sm">{user?.email}</span>
                  <button
                    onClick={handleLogout}
                    className="btn-ghost text-sm px-4 py-2"
                    aria-label="Log out"
                  >
                    Logout
                  </button>
                </div>
              </>
            ) : (
              <Link to="/app/auth" className="btn-primary text-sm px-4 py-2">
                Sign In
              </Link>
            )}
          </div>
        </div>
      </div>
    </nav>
  );
}
