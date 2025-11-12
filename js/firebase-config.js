// Firebase Configuration - Updated to Latest SDK (v10.8.0)
// ✅ Compatible with Dynamic Links deprecation
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-app.js";
import { 
  getAuth, 
  createUserWithEmailAndPassword, 
  signInWithEmailAndPassword,
  signOut,
  onAuthStateChanged,
  updateProfile,
  sendPasswordResetEmail  // ✅ Added for password reset
} from "https://www.gstatic.com/firebasejs/10.8.0/firebase-auth.js";
import { 
  getFirestore, 
  doc, 
  setDoc, 
  getDoc,
  collection,
  addDoc 
} from "https://www.gstatic.com/firebasejs/10.8.0/firebase-firestore.js";

// Firebase Configuration for Student Hub SIH 2024
// ✅ Project Created: student-hub-sih-2024
const firebaseConfig = {
  apiKey: "your-api-key-here",                    // TODO: Get from Firebase Console
  authDomain: "student-hub-sih-2024.firebaseapp.com",    // ✅ Updated with your project ID
  projectId: "student-hub-sih-2024",             // ✅ Your actual project ID  
  storageBucket: "student-hub-sih-2024.appspot.com",     // ✅ Updated with your project ID
  messagingSenderId: "your-messaging-sender-id",  // TODO: Get from Firebase Console
  appId: "your-app-id-here"                      // TODO: Get from Firebase Console
};

// 🔥 INSTRUCTIONS TO GET YOUR CONFIG:
// 1. Go to https://console.firebase.google.com/
// 2. Create project: "Student Hub SIH 2024" 
// 3. Go to Project Settings → General → Your apps
// 4. Add Web App → Copy config object
// 5. Replace the values above with your actual config

// Initialize Firebase
const app = initializeApp(firebaseConfig);
const auth = getAuth(app);
const db = getFirestore(app);

// Export functions for use in other files
window.firebaseAuth = {
  auth,
  db,
  createUserWithEmailAndPassword,
  signInWithEmailAndPassword,
  signOut,
  onAuthStateChanged,
  updateProfile,
  sendPasswordResetEmail,  // ✅ Added for password reset
  doc,
  setDoc,
  getDoc,
  collection,
  addDoc
};

// Check authentication state
onAuthStateChanged(auth, (user) => {
  if (user) {
    console.log("User is signed in:", user.email);
    // Store user info in sessionStorage
    sessionStorage.setItem('currentUser', JSON.stringify({
      uid: user.uid,
      email: user.email,
      displayName: user.displayName
    }));
  } else {
    console.log("User is signed out");
    sessionStorage.removeItem('currentUser');
  }
});