const hre = require("hardhat");

async function main() {
  const Charity = await hre.ethers.getContractFactory("CharityContract");
  const charity = await Charity.deploy(); 
  await charity.waitForDeployment();      

  console.log(`✅ Contract deployed to: ${charity.target}`);
}

main().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
