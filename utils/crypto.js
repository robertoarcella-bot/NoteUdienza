const CryptoJS = require('crypto-js');
const crypto = require('crypto');

// Hash the note code to use as DB key (we never store the code itself)
function hashCode(code) {
  return crypto.createHash('sha256').update(code).digest('hex');
}

// Encrypt content using the note code as passphrase (AES-256)
function encrypt(text, code) {
  if (!text) return '';
  return CryptoJS.AES.encrypt(text, code).toString();
}

// Decrypt content using the note code as passphrase
function decrypt(encryptedText, code) {
  if (!encryptedText) return '';
  try {
    const bytes = CryptoJS.AES.decrypt(encryptedText, code);
    return bytes.toString(CryptoJS.enc.Utf8);
  } catch {
    return '';
  }
}

// Generate a random code
function generateCode() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
  let code = '';
  const bytes = crypto.randomBytes(12);
  for (let i = 0; i < 12; i++) {
    code += chars[bytes[i] % chars.length];
  }
  return code;
}

module.exports = { hashCode, encrypt, decrypt, generateCode };
