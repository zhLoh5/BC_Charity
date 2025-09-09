// hardhat.config.js
require("@nomicfoundation/hardhat-toolbox");
require("dotenv").config();

const {
  RPC_URL_LOCAL,        
  RPC_URL_GANACHE,      
  GANACHE_PRIVATE_KEY,  
} = process.env;

module.exports = {
  solidity: "0.8.20",
  defaultNetwork: "hardhat",
  networks: {
    
    hardhat: { chainId: 31337 },

    
    localhost: {
      url: RPC_URL_LOCAL || "http://127.0.0.1:8545",
     
    },

    
    ganache: {
      url: RPC_URL_GANACHE || "http://127.0.0.1:7545",
      chainId: 1337,
      
      accounts: GANACHE_PRIVATE_KEY ? [GANACHE_PRIVATE_KEY] : undefined,
    },
  },
};
