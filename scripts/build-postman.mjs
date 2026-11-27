/**
 * Builds a Postman collection from the API contract, openapi/openapi.yaml, with
 * Postman's own converter (openapi-to-postmanv2). Run with `npm run docs:postman`;
 * `npm run build` runs it too. The result is served at /docs/postman.json.
 */
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import converter from 'openapi-to-postmanv2';

const SPEC = 'openapi/openapi.yaml';
const OUTPUT = 'openapi/build/marquee-api.postman_collection.json';

const spec = await readFile(SPEC, 'utf8');

const result = await new Promise((resolve, reject) => {
    converter.convert(
        { type: 'string', data: spec },
        {
            folderStrategy: 'Tags',
            requestParametersResolution: 'Example',
            exampleParametersResolution: 'Example',
            includeAuthInfoInExample: true,
        },
        (error, conversion) => (error ? reject(error) : resolve(conversion)),
    );
});

if (!result.result) {
    console.error(`Couldn't convert ${SPEC}: ${result.reason}`);
    process.exit(1);
}

const collection = result.output[0].data;

// Requests go to {{baseUrl}}. The server fills in the real address when the collection
// is downloaded (DocsController::postman), so one build works for every environment.
collection.variable = [
    ...(collection.variable ?? []).filter((variable) => variable.key !== 'baseUrl'),
    { key: 'baseUrl', value: '/api', type: 'string' },
];

await mkdir('openapi/build', { recursive: true });
await writeFile(OUTPUT, `${JSON.stringify(collection, null, 2)}\n`);
console.log(`Wrote ${OUTPUT} (${collection.item?.length ?? 0} folders).`);
