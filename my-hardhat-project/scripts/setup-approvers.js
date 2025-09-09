const hre = require("hardhat");

async function main() {
  const addr = "<0xb2317219393a6121F89191cF4ca66ef2Da5f9880>";//*
  const cc = await hre.ethers.getContractAt("CharityContract", addr);

  console.log("current admin:", await cc.admin());

  const tx1 = await cc.setAdmin("0xaD25Ca42e1284963D456D20B152b3FBa76430a15");//*
  await tx1.wait();

  await (await cc.setApprover("0xaD25Ca42e1284963D456D20B152b3FBa76430a15", true)).wait();//*
  //await (await cc.setApprover("0xAnotherApprover", true)).wait();//

  console.log("done.");
}

main().catch((e) => { console.error(e); process.exit(1); });

//npx hardhat run scripts/setup-approvers.js --network Ganache