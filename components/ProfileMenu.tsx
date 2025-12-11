import { useState, useRef, useEffect } from 'react';
import { useQuery } from '@tanstack/react-query';
import { User, LogOut, Edit3 } from 'lucide-react';
import { useOnClickOutside } from '../hooks/useOnClickOutside';

// Types
type Department = 'Birth Certification' | 'ID Service' | 'Residence Registration' | 'Land Management';

interface UserProfile {
  name: string;
  email: string;
  profilePicture?: string;
  department: Department;
}

// API fetch function
const fetchCurrentUser = async (): Promise<UserProfile> => {
  const response = await fetch('/api/current-user');
  if (!response.ok) {
    throw new Error('Failed to fetch user profile');
  }
  return response.json();
};

// Department color mapping
const getDepartmentColor = (department: Department): string => {
  const colors = {
    'Birth Certification': 'bg-purple-200 text-purple-800',
    'ID Service': 'bg-blue-200 text-blue-800',
    'Residence Registration': 'bg-green-200 text-green-800',
    'Land Management': 'bg-orange-200 text-orange-800'
  };
  return colors[department] || 'bg-gray-200 text-gray-800';
};

export function ProfileMenu() {
  const [isOpen, setIsOpen] = useState(false);
  const menuRef = useRef<HTMLDivElement>(null);
  const { data: user, error, isLoading } = useQuery<UserProfile>(['currentUser'], fetchCurrentUser);

  // Close menu when clicking outside
  useOnClickOutside(menuRef, () => setIsOpen(false));

  // Handle logout
  const handleLogout = async () => {
    try {
      await fetch('/logout', { method: 'POST' });
      window.location.href = '/login';
    } catch (error) {
      console.error('Logout failed:', error);
    }
  };

  return (
    <div className="relative" ref={menuRef}>
      {/* Profile Button */}
      <button
        className="relative w-16 h-16 rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500"
        onClick={() => setIsOpen(!isOpen)}
        aria-expanded={isOpen}
        aria-haspopup="true"
        aria-label="User menu"
      >
        {isLoading ? (
          <div className="animate-pulse bg-gray-200 w-full h-full rounded-full" />
        ) : error ? (
          <div className="w-full h-full rounded-full bg-gray-100 flex items-center justify-center" 
               title="Profile unavailable">
            <User className="w-8 h-8 text-gray-400" />
          </div>
        ) : (
          user?.profilePicture ? (
            <img
              src={user.profilePicture}
              alt={`${user.name}'s profile`}
              className="w-full h-full object-cover rounded-full"
            />
          ) : (
            <div className="w-full h-full rounded-full bg-primary-100 flex items-center justify-center">
              <span className="text-xl font-medium text-primary-700">
                {user?.name.charAt(0).toUpperCase()}
              </span>
            </div>
          )
        )}
      </button>

      {/* Dropdown Menu */}
      {isOpen && (
        <div className="absolute right-0 mt-2 w-72 rounded-lg shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-50">
          <div className="px-4 py-3">
            {error ? (
              <div className="text-sm text-gray-500">Profile unavailable</div>
            ) : (
              <>
                <div className="flex items-center">
                  <div className="flex-shrink-0">
                    {user?.profilePicture ? (
                      <img
                        className="h-10 w-10 rounded-full"
                        src={user.profilePicture}
                        alt=""
                      />
                    ) : (
                      <div className="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center">
                        <span className="text-sm font-medium text-primary-700">
                          {user?.name.charAt(0).toUpperCase()}
                        </span>
                      </div>
                    )}
                  </div>
                  <div className="ml-3">
                    <div className="text-base font-semibold text-gray-800">
                      {user?.name}
                    </div>
                    <div className="text-sm font-medium text-gray-500">
                      {user?.email}
                    </div>
                  </div>
                </div>
                {user?.department && (
                  <div className="mt-3">
                    <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getDepartmentColor(user.department)}`}>
                      {user.department}
                    </span>
                  </div>
                )}
              </>
            )}
          </div>
          
          <div className="border-t border-gray-100" />
          
          <a
            href="/profile"
            className="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 flex items-center"
            role="menuitem"
          >
            <Edit3 className="mr-2 h-4 w-4" />
            Edit Profile
          </a>
          
          <button
            onClick={handleLogout}
            className="block w-full text-left px-4 py-2 text-sm text-red-700 hover:bg-red-50 flex items-center"
            role="menuitem"
          >
            <LogOut className="mr-2 h-4 w-4" />
            Logout
          </button>
        </div>
      )}
    </div>
  );
}

// Test stub
if (process.env.NODE_ENV === 'test') {
  describe('ProfileMenu', () => {
    it('renders without crashing', () => {
      // Add test implementation
    });

    it('displays user information when data is loaded', () => {
      // Add test implementation
    });

    it('shows error state when API fails', () => {
      // Add test implementation
    });

    it('handles logout correctly', () => {
      // Add test implementation
    });
  });
}

// Custom hook for handling clicks outside
function useOnClickOutside(ref: React.RefObject<HTMLElement>, handler: () => void) {
  useEffect(() => {
    const listener = (event: MouseEvent | TouchEvent) => {
      if (!ref.current || ref.current.contains(event.target as Node)) {
        return;
      }
      handler();
    };

    document.addEventListener('mousedown', listener);
    document.addEventListener('touchstart', listener);

    return () => {
      document.removeEventListener('mousedown', listener);
      document.removeEventListener('touchstart', listener);
    };
  }, [ref, handler]);
} 