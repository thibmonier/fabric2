import { defineRailway, github, project, service } from "railway/iac";
// This repository manages only its own resources in the environment. Other
// repositories export their own partial name.
// See https://docs.railway.com/infrastructure-as-code#multi-repo-projects
export const partial = "web";
export default defineRailway(() => {
  const web = service("web", {
    // La demo suit main : chaque merge redéploie (migrations en preDeploy).
    source: github("thibmonier/fabric2", { branch: "main", checkSuites: false }),
    build: { buildEnvironment: "V3", builder: "DOCKERFILE", dockerfilePath: "Dockerfile" },
    start: "/app/docker/demarrer-demo.sh",
    healthcheck: "/sante",
    healthcheckTimeout: 120,
    preDeploy: "php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration",
    replicas: { "europe-west4-drams3a": 1 },
  });

  return project("fabric2", {
    variables: { managed: false },
    resources: [web],
  });
});
