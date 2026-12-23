const { createAppAuth } = require('@octokit/auth-app');
const { Octokit } = require('@octokit/rest');
const { SodiumPlus, X25519PublicKey } = require('sodium-plus');
const { parse } = require('yaml');
const fs = require('node:fs/promises');

const configDirectory = './configuration';
const repoOwner = 'redacted';

// Bring in the secrets
const appId = process.env.APP_ID;
const clientId = process.env.APP_CLIENT_ID;
const clientSecret = process.env.APP_CLIENT_SECRET;
const installationId = process.env.APP_INSTALLATION_ID;
const privateRSAKey = process.env.PRIVATE_KEY;

const appConnection = new Octokit({
  auth: {
    appId: appId,
    privateKey: privateRSAKey,
    clientId: clientId,
    clientSecret: clientSecret,
    installationId: installationId,
    type: 'app'
  },
  authStrategy: createAppAuth,
});

const appAuth = createAppAuth({
  appId: appId,
  privateKey: privateRSAKey,
  clientId: clientId,
  clientSecret: clientSecret,
});

async function main() {
  // Get JWT token
  const {token} = await appAuth({type: "app"})

  // Make connection using that JWT
  const tokenConnection = new Octokit({
    auth: `token ${token}`
  });

  // Scan config directory and rotate all configured repos
  const dir = await fs.opendir(configDirectory);

  for await (const file of dir) {
    if (file.name.indexOf('.yml') > -1) {
      const configuration = parse(await fs.readFile([configDirectory, file.name].join('/'), 'utf8'));

      // Yank public key from repo - it's already base64 encoded. data.key
      const { data: { key, key_id } } = await appConnection.actions.getRepoPublicKey({
        owner: repoOwner,
        repo: configuration.repo,
      });

      // Generate token to actually inject the next token as a secret into repo
      const newWriteToken = await tokenConnection.rest.apps.createInstallationAccessToken({
        installation_id: installationId,
        permissions: {
          secrets: 'write',
        },
        repositories: [configuration.repo]
      });

      // Our actual new secret
      const newToken = await tokenConnection.rest.apps.createInstallationAccessToken({
        installation_id: installationId,
        permissions: configuration.permissions,
        repositories: [configuration.repo]
      });

      const sodium = await SodiumPlus.auto();
      const keyBytes = X25519PublicKey.from(Buffer.from(key, 'base64'), 'hex');
      const encryptedBytes = await sodium.crypto_box_seal(newToken.data.token, keyBytes);
      const encryptedSecret = Buffer.from(encryptedBytes).toString('base64');

      // Connection to write new secret. Then connection will suicide it's own token
      const tokenWriterConnection = new Octokit({
        auth: `token ${newWriteToken.data.token}`
      });

      // Write secret
      await tokenWriterConnection.rest.actions.createOrUpdateRepoSecret({
        owner: repoOwner,
        repo: configuration.repo,
        secret_name: configuration['target-secret'],
        encrypted_value: encryptedSecret,
        key_id: key_id,
      });

      console.info('Rotated', configuration.repo, 'secret', configuration['target-secret']);

      // Remove secret writer token.
      tokenWriterConnection.rest.apps.revokeInstallationAccessToken();
    }
  }
}

main().then().catch(err => {
  console.log(err.message);
  console.log(err.stack);
  process.exitCode = 1;
});
