'use strict';
const fs=require('node:fs'),path=require('node:path');
const directory=process.cwd();
const esbuild=require(require.resolve('esbuild',{paths:[directory]}));
const result=esbuild.buildSync({
 entryPoints:[path.resolve(__dirname,'rich.js')],nodePaths:[path.resolve(directory,'node_modules')],
 bundle:true,format:'iife',globalName:'HoloRich',minify:true,target:'es2021',platform:'browser',metafile:true,
 outfile:path.resolve(directory,'rich-bundle.js'),legalComments:'inline',define:{'process.env.NODE_ENV':'"production"'}
});
const used=new Set(Object.keys(result.metafile.inputs).flatMap(f=>{
 const parts=f.split('node_modules/');if(parts.length<2)return [];
 const s=parts[parts.length-1];return [s.split('/').slice(0,s.startsWith('@')?2:1).join('/')];
}));
const notes=[];
for(const name of Array.from(used).sort()){
 const dir=path.join(directory,'node_modules',name);
 const pkg=JSON.parse(fs.readFileSync(path.join(dir,'package.json')));
 const file=fs.readdirSync(dir).find(n=>/^licen[cs]e(\..+)?$/i.test(n));
 if(!file)throw Error('Missing license for '+name);
 notes.push(name+' '+pkg.version+'\n\n'+fs.readFileSync(path.join(dir,file),'utf8'));
}
fs.writeFileSync('NOTICES.txt',notes.join('\n\n-----------------\n\n'));
console.log('Bundled locally',notes.length,'packages');
