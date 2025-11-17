const fetch = require("node-fetch");

async function testCreatureFromTheBlackLagoon() {
  const baseUrl = "http://localhost:3000";
  const gameName = "CreatureFromTheBlackLagoonNET";
  const gameDirectory = "./games";

  // Test 1: Init request
  console.log("\n=== Testing INIT request ===");
  try {
    const initRequest = {
      gameName: gameName,
      action: "init",
      postData: {
        action: "init",
        bet_betlevel: 1,
        bet_denomination: 5,
        slotEvent: "init",
        wantsfreerounds: true,
        freeroundmode: false,
        wantsreels: true,
        player_id: "test_player_123",
      },
      gameDirectory: gameDirectory,
    };

    const initResponse = await fetch(`${baseUrl}/execute`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(initRequest),
    });

    console.log("Init Response status:", initResponse.status);
    const initResult = await initResponse.text();
    console.log("Init Response:", initResult.substring(0, 500) + "...");

    if (!initResponse.ok) {
      throw new Error(`Init request failed! Status: ${initResponse.status}`);
    }
  } catch (error) {
    console.error("Error during init test:", error);
    return;
  }

  // Test 2: Spin request
  console.log("\n=== Testing SPIN request ===");
  try {
    const spinRequest = {
      gameName: gameName,
      action: "spin",
      postData: {
        action: "spin",
        gameId: "blacklagoon_mobile_html",
        "bet.betlevel": 1,
        "bet.denomination": 5,
        "bet.betlines": "0-19",
        slotEvent: "bet",
        wantsfreerounds: true,
        freeroundmode: false,
        wantsreels: true,
        player_id: "test_player_123",
      },
      gameDirectory: gameDirectory,
    };

    const spinResponse = await fetch(`${baseUrl}/`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(spinRequest),
    });

    console.log("Spin Response status:", spinResponse.status);
    const spinResult = await spinResponse.text();
    console.log("Spin Response:", spinResult.substring(0, 500) + "...");

    if (!spinResponse.ok) {
      throw new Error(`Spin request failed! Status: ${spinResponse.status}`);
    }
  } catch (error) {
    console.error("Error during spin test:", error);
  }
}

// Wait a bit for server to be ready, then run tests
setTimeout(() => {
  testCreatureFromTheBlackLagoon()
    .then(() => {
      console.log("\n=== Test completed ===");
      process.exit(0);
    })
    .catch((error) => {
      console.error("Test failed:", error);
      process.exit(1);
    });
}, 2000);
