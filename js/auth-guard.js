// Authentication Guard - Include this in protected pages
import { getAuth, onAuthStateChanged, signOut } from "https://www.gstatic.com/firebasejs/10.7.0/firebase-auth.js";
import { getFirestore, doc, getDoc } from "https://www.gstatic.com/firebasejs/10.7.0/firebase-firestore.js";

const auth = getAuth();
const db = getFirestore();

// Check if user is authenticated
function checkAuth() {
  return new Promise((resolve) => {
    onAuthStateChanged(auth, (user) => {
      if (user) {
        // User is signed in
        resolve(user);
      } else {
        // User is signed out, redirect to login
        window.location.href = 'login.html';
      }
    });
  });
}

// Get current user data from Firestore
async function getCurrentUserData(uid) {
  try {
    const userDoc = await getDoc(doc(db, 'users', uid));
    if (userDoc.exists()) {
      return userDoc.data();
    } else {
      console.log("No user document found!");
      return null;
    }
  } catch (error) {
    console.error("Error getting user document:", error);
    return null;
  }
}

// Logout function
async function logout() {
  try {
    await signOut(auth);
    sessionStorage.removeItem('currentUser');
    window.location.href = 'login.html';
  } catch (error) {
    console.error('Error signing out:', error);
    alert('Error signing out. Please try again.');
  }
}

// Update user profile display
function updateProfileDisplay(userData) {
  // Update profile name
  const profileElements = document.querySelectorAll('.user-name, .profile-name');
  profileElements.forEach(element => {
    if (element) {
      element.textContent = `${userData.firstName} ${userData.lastName}`;
    }
  });

  // Update department
  const departmentElements = document.querySelectorAll('.user-department');
  departmentElements.forEach(element => {
    if (element) {
      element.textContent = userData.department;
    }
  });

  // Update faculty ID
  const facultyIdElements = document.querySelectorAll('.faculty-id');
  facultyIdElements.forEach(element => {
    if (element) {
      element.textContent = userData.facultyId;
    }
  });

  // Update email
  const emailElements = document.querySelectorAll('.user-email');
  emailElements.forEach(element => {
    if (element) {
      element.textContent = userData.email;
    }
  });
}

// Initialize auth guard
async function initAuthGuard() {
  try {
    const user = await checkAuth();
    if (user) {
      const userData = await getCurrentUserData(user.uid);
      if (userData) {
        updateProfileDisplay(userData);
        
        // Store in sessionStorage for quick access
        sessionStorage.setItem('currentUser', JSON.stringify({
          uid: user.uid,
          email: user.email,
          displayName: user.displayName,
          ...userData
        }));
      }
    }
  } catch (error) {
    console.error('Auth guard initialization failed:', error);
  }
}

// Attach logout event listeners
document.addEventListener('DOMContentLoaded', () => {
  // Find all logout buttons and attach event listeners
  const logoutButtons = document.querySelectorAll('[href="login.html"], .logout-btn');
  logoutButtons.forEach(button => {
    button.addEventListener('click', (e) => {
      e.preventDefault();
      logout();
    });
  });
});

// Export functions for use in other scripts
window.authGuard = {
  checkAuth,
  getCurrentUserData,
  logout,
  updateProfileDisplay,
  initAuthGuard
};

// Auto-initialize when script loads
initAuthGuard();