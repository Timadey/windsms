import{c as w,r as j,j as u}from"./app-Dh3jvDGr.js";import{F as k}from"./field-BET5lccN.js";import{c as x}from"./createLucideIcon-Cg6a3M4q.js";/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const E=[["path",{d:"M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49",key:"ct8e1f"}],["path",{d:"M14.084 14.158a3 3 0 0 1-4.242-4.242",key:"151rxh"}],["path",{d:"M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143",key:"13bj9a"}],["path",{d:"m2 2 20 20",key:"1ooewy"}]],b=x("EyeOff",E);/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const M=[["path",{d:"M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0",key:"1nclc0"}],["circle",{cx:"12",cy:"12",r:"3",key:"1v7zrd"}]],N=x("Eye",M);function F(l){const e=w.c(18);let t,r,n;e[0]!==l?({label:r,name:n,...t}=l,e[0]=l,e[1]=t,e[2]=r,e[3]=n):(t=e[1],r=e[2],n=e[3]);const d=r===void 0?"Password":r,p=n===void 0?"password":n,[s,h]=j.useState(!1),f=s?b:N,m=s?"text":"password",y=s?"Hide password":"Show password";let o;e[4]!==s?(o=()=>h(!s),e[4]=s,e[5]=o):o=e[5];let a;e[6]!==f?(a=u.jsx(f,{className:"size-5"}),e[6]=f,e[7]=a):a=e[7];let c;e[8]!==y||e[9]!==o||e[10]!==a?(c=u.jsx("button",{type:"button","aria-label":y,onClick:o,className:"flex size-11 items-center justify-center text-muted-foreground",children:a}),e[8]=y,e[9]=o,e[10]=a,e[11]=c):c=e[11];let i;return e[12]!==d||e[13]!==p||e[14]!==t||e[15]!==m||e[16]!==c?(i=u.jsx(k,{label:d,name:p,type:m,required:!0,suffix:c,...t}),e[12]=d,e[13]=p,e[14]=t,e[15]=m,e[16]=c,e[17]=i):i=e[17],i}export{F as P};
